<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use ZipArchive;

class OwnPlayStoreService
{
    public const LOCAL_PREFIX = 'local://';

    public ?string $lastError = null;

    /**
     * Download the latest APK (or Split APK / App Bundle) directly from Google Play
     * using the self-hosted Own Engine. Supports apps that exist ONLY on Google Play.
     *
     * Drivers:
     *   1) apkeep_cli   — Runs self-hosted `apkeep` binary directly on this server (no 3rd-party API)
     *   2) local_bridge — Calls included self-hosted `tools/playstore-bridge/server.py`
     */
    public function resolve(string $packageName, array $options = [], bool $forceFresh = false): ?array
    {
        $this->lastError = null;

        if (! preg_match('/^[a-zA-Z][a-zA-Z0-9_]*(\.[a-zA-Z0-9_]+)+$/', $packageName)) {
            $this->lastError = 'Invalid Android package name format.';
            return null;
        }

        $driver = (string) Setting::getValue('own_engine_driver', 'apkeep_cli');

        if ($driver === 'local_bridge') {
            return $this->resolveViaLocalBridge($packageName, $options, $forceFresh);
        }

        return $this->resolveViaApkeepCli($packageName, $options, $forceFresh);
    }

    /**
     * 1-click Admin Panel diagnostic test for ANY Play Store–only package.
     */
    public function testPackage(string $packageName): array
    {
        $result = $this->resolve($packageName, [], true);
        if ($result) {
            return [
                'ok' => true,
                'message' => 'Direct Google Play download succeeded!',
                'details' => $result,
            ];
        }

        return [
            'ok' => false,
            'message' => $this->lastError ?: 'Own Play Store Engine could not download this package.',
            'details' => $this->healthStatus(),
        ];
    }

    /**
     * Test a specific Google Play account (Email + AAS Token) against a package.
     */
    public function testAccount(string $email, string $aasToken, string $packageName = 'com.whatsapp'): array
    {
        $this->lastError = null;
        $account = ['email' => trim($email), 'aas_token' => trim($aasToken), 'enabled' => true];
        if ($account['email'] === '' || $account['aas_token'] === '') {
            return ['ok' => false, 'message' => 'Both Google Email and AAS Token are required to test.'];
        }

        $driver = (string) Setting::getValue('own_engine_driver', 'apkeep_cli');
        $result = $driver === 'local_bridge'
            ? $this->resolveViaLocalBridge($packageName, [], true, $account)
            : $this->resolveViaApkeepCli($packageName, [], true, $account);

        if ($result) {
            return [
                'ok' => true,
                'message' => "Account {$account['email']} verified! Resolved {$packageName} (" . ($result['file_size_human'] ?? 'OK') . ').',
                'details' => $result,
            ];
        }

        return [
            'ok' => false,
            'message' => "Account {$account['email']} failed: " . ($this->lastError ?: 'Unknown error'),
        ];
    }

    /**
     * Return all configured Google Play burner accounts (pool + legacy single pair).
     */
    public function getAccountPool(bool $onlyEnabled = true): array
    {
        $pool = [];
        $seen = [];

        $rawJson = (string) Setting::getValue('own_engine_accounts_json', '[]');
        $decoded = json_decode($rawJson, true);
        if (is_array($decoded)) {
            foreach ($decoded as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $email = trim((string) ($row['email'] ?? ''));
                $token = trim((string) ($row['aas_token'] ?? ''));
                $enabled = array_key_exists('enabled', $row) ? (bool) $row['enabled'] : true;
                if ($email === '' || $token === '') {
                    continue;
                }
                if ($onlyEnabled && ! $enabled) {
                    continue;
                }
                $key = strtolower($email);
                if (! isset($seen[$key])) {
                    $seen[$key] = true;
                    $pool[] = [
                        'label' => trim((string) ($row['label'] ?? '')) ?: $email,
                        'email' => $email,
                        'aas_token' => $token,
                        'enabled' => $enabled,
                    ];
                }
            }
        }

        $legacyEmail = trim((string) Setting::getValue('own_engine_google_email', ''));
        $legacyToken = trim((string) Setting::getValue('own_engine_aas_token', ''));
        if ($legacyEmail !== '' && $legacyToken !== '' && ! isset($seen[strtolower($legacyEmail)])) {
            $pool[] = [
                'label' => $legacyEmail,
                'email' => $legacyEmail,
                'aas_token' => $legacyToken,
                'enabled' => true,
            ];
        }

        return $pool;
    }

    /**
     * Rotate accounts round-robin so multiple accounts share load & fail over automatically.
     */
    protected function rotatedPool(?array $specificAccount = null): array
    {
        if ($specificAccount !== null) {
            return [$specificAccount];
        }

        $pool = $this->getAccountPool(true);
        if (count($pool) <= 1) {
            return $pool;
        }

        $idx = (int) cache()->get('own_engine_rr_idx', 0);
        $offset = $idx % count($pool);
        cache()->put('own_engine_rr_idx', $idx + 1, now()->addDays(7));

        return array_merge(array_slice($pool, $offset), array_slice($pool, 0, $offset));
    }

    /**
     * Return a cached local APK/APKS bundle if fresh, otherwise invoke the self-hosted `apkeep` CLI.
     */
    protected function resolveViaApkeepCli(string $packageName, array $options = [], bool $forceFresh = false, ?array $specificAccount = null): ?array
    {
        $binary = trim((string) Setting::getValue('own_engine_binary_path', '/usr/local/bin/apkeep'));
        if ($binary === '' || ! is_file($binary) || ! is_executable($binary)) {
            $which = trim((string) @shell_exec('command -v apkeep 2>/dev/null'));
            if ($which === '' || ! is_executable($which)) {
                $this->lastError = "apkeep binary not found at \"{$binary}\" or in PATH. Install apkeep on your server to download Play Store–only apps.";
                return null;
            }
            $binary = $which;
        }

        $storageRoot = storage_path('app/apks/' . $packageName);
        $cacheEnabled = (string) Setting::getValue('own_engine_cache_enabled', '1') === '1';
        $ttlHours = max(1, (int) Setting::getValue('cache_ttl_hours', 6));

        if (! $forceFresh && $cacheEnabled && is_dir($storageRoot)) {
            $cachedFile = $this->findLatestPackageArtifact($storageRoot);
            if ($cachedFile && (time() - filemtime($cachedFile)) < ($ttlHours * 3600)) {
                return $this->buildLocalResult($cachedFile, 'Own Google Play Engine (Cached)');
            }
        }

        $accounts = $this->rotatedPool($specificAccount);
        $device = trim((string) Setting::getValue('own_engine_device_profile', 'px_9a'));
        $splitMode = (string) Setting::getValue('own_engine_split_mode', 'auto_bundle');

        if (empty($accounts)) {
            $this->lastError = 'No Google Account Email & AAS Token configured in Admin Panel → Own Engine & API Mode.';
            Log::info('OwnPlayStoreService: ' . $this->lastError);
            return null;
        }

        $optFlags = ['device=' . ($device !== '' ? $device : 'px_9a')];
        if (! empty($options['language']) && preg_match('/^[a-z]{2}(_[A-Z]{2})?$/', $options['language'])) {
            $optFlags[] = 'locale=' . $options['language'];
        }
        if ($splitMode === 'auto_bundle') {
            $optFlags[] = 'split_apk=1';
        }

        $errors = [];
        foreach ($accounts as $account) {
            File::ensureDirectoryExists($storageRoot);

            foreach (File::allFiles($storageRoot) as $old) {
                @unlink($old->getPathname());
            }
            foreach (File::directories($storageRoot) as $subDir) {
                File::deleteDirectory($subDir);
            }

            $args = [
                $binary,
                '-a', $packageName,
                '-d', 'google-play',
                '-e', $account['email'],
                '-t', $account['aas_token'],
                '-o', implode(',', $optFlags),
                $storageRoot,
            ];

            $process = new Process($args);
            $process->setTimeout(240);

            try {
                $process->run();
                if (! $process->isSuccessful()) {
                    $err = trim($process->getErrorOutput() ?: $process->getOutput());
                    $errors[] = "{$account['email']}: " . mb_substr($err, -200);
                    Log::warning("OwnPlayStoreService apkeep failed ({$account['email']}) for {$packageName}: " . $err);
                    continue;
                }
            } catch (\Throwable $e) {
                $errors[] = "{$account['email']}: " . $e->getMessage();
                Log::warning("OwnPlayStoreService process exception ({$account['email']}) for {$packageName}: " . $e->getMessage());
                continue;
            }

            $artifact = $this->packageArtifactsIfSplit($packageName, $storageRoot);
            if ($artifact) {
                return $this->buildLocalResult($artifact, 'Own Direct Google Play Engine');
            }

            $errors[] = "{$account['email']}: no .apk/.apks produced";
        }

        $this->lastError = 'All configured Google accounts failed: ' . implode(' | ', $errors);
        return null;
    }

    /**
     * If Google Play returned multiple split APKs (common for ALL new Play Store apps!),
     * automatically bundle them into one downloadable `.apks` zip archive.
     */
    protected function packageArtifactsIfSplit(string $packageName, string $dir): ?string
    {
        if (! is_dir($dir)) {
            return null;
        }

        $files = [];
        foreach (File::allFiles($dir) as $file) {
            $ext = strtolower($file->getExtension());
            if (in_array($ext, ['apk', 'xapk', 'apks', 'obb'], true) && $file->getSize() > 1024) {
                $files[] = $file->getPathname();
            }
        }

        if (empty($files)) {
            return null;
        }

        // Already a single APK / XAPK / APKS bundle
        if (count($files) === 1) {
            return $files[0];
        }

        // Multiple split APKs -> bundle into a single .apks archive using ZipArchive
        if (! class_exists(ZipArchive::class)) {
            usort($files, fn ($a, $b) => filesize($b) <=> filesize($a));
            return $files[0];
        }

        $bundlePath = $dir . DIRECTORY_SEPARATOR . $packageName . '-bundle.apks';
        $zip = new ZipArchive();
        if ($zip->open($bundlePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->lastError = 'Failed to create split APK bundle archive.';
            return $files[0];
        }

        foreach ($files as $f) {
            $zip->addFile($f, basename($f));
        }
        $zip->close();

        return is_file($bundlePath) ? $bundlePath : $files[0];
    }

    /**
     * Call the included self-hosted Python HTTP bridge (`tools/playstore-bridge/server.py`).
     */
    protected function resolveViaLocalBridge(string $packageName, array $options = [], bool $forceFresh = false, ?array $specificAccount = null): ?array
    {
        $bridgeUrl = rtrim(trim((string) Setting::getValue('own_engine_bridge_url', 'http://127.0.0.1:8085')), '/');
        if ($bridgeUrl === '' || ! filter_var($bridgeUrl, FILTER_VALIDATE_URL)) {
            $this->lastError = 'Invalid Local Bridge URL in Admin Panel.';
            return null;
        }

        $accounts = $this->rotatedPool($specificAccount);
        $secret = trim((string) Setting::getValue('own_engine_bridge_secret', ''));
        $attempts = ! empty($accounts) ? $accounts : [null];
        $errors = [];

        foreach ($attempts as $account) {
            try {
                $headers = [];
                if ($secret !== '') {
                    $headers['X-Bridge-Token'] = $secret;
                }
                if (is_array($account) && ! empty($account['email']) && ! empty($account['aas_token'])) {
                    $headers['X-Google-Email'] = $account['email'];
                    $headers['X-Google-Aas-Token'] = $account['aas_token'];
                }

                $res = Http::withHeaders($headers)
                    ->timeout(180)
                    ->get($bridgeUrl . '/download', [
                        'package' => $packageName,
                        'arch' => $options['arch'] ?? 'arm64-v8a',
                        'lang' => $options['language'] ?? 'en',
                        'fresh' => $forceFresh ? '1' : '0',
                    ]);

                if (! $res->successful()) {
                    $errors[] = ($account['email'] ?? 'bridge') . ': HTTP ' . $res->status() . ' ' . mb_substr($res->body(), 0, 180);
                    continue;
                }

                $json = $res->json();
                $url = $json['download_url'] ?? null;
                if (! $url) {
                    $errors[] = ($account['email'] ?? 'bridge') . ': missing download_url';
                    continue;
                }

                return [
                    'download_url' => $url,
                    'download_provider' => $json['provider'] ?? 'Own Google Play Bridge',
                    'version_name' => $json['version_name'] ?? null,
                    'version_code' => isset($json['version_code']) ? (string) $json['version_code'] : null,
                    'file_size_bytes' => isset($json['size_bytes']) ? (int) $json['size_bytes'] : null,
                    'file_size_human' => $json['size_human'] ?? null,
                    'md5_checksum' => $json['md5'] ?? null,
                    'sha1_checksum' => $json['sha1'] ?? null,
                    'malware_status' => 'OFFICIAL GOOGLE PLAY',
                ];
            } catch (\Throwable $e) {
                $errors[] = ($account['email'] ?? 'bridge') . ': ' . $e->getMessage();
                Log::warning("OwnPlayStoreService bridge failed for {$packageName}: " . $e->getMessage());
            }
        }

        $this->lastError = 'Local bridge failed: ' . implode(' | ', $errors);
        return null;
    }

    /**
     * Resolve absolute filesystem path for a `local://` APK/APKS URI safely.
     */
    public function resolveLocalPath(string $uri): ?string
    {
        if (! str_starts_with($uri, self::LOCAL_PREFIX)) {
            return null;
        }

        $relative = ltrim(substr($uri, strlen(self::LOCAL_PREFIX)), '/\\');
        if (str_contains($relative, '..')) {
            return null;
        }

        $full = storage_path('app/' . $relative);
        $realBase = realpath(storage_path('app/apks'));
        $realTarget = realpath($full);

        if (! $realBase || ! $realTarget || ! str_starts_with($realTarget, $realBase)) {
            return null;
        }

        return is_file($realTarget) ? $realTarget : null;
    }

    /**
     * Live readiness summary for Admin Panel Dashboard & Engine settings.
     */
    public function healthStatus(): array
    {
        $binary = trim((string) Setting::getValue('own_engine_binary_path', '/usr/local/bin/apkeep'));
        $which = trim((string) @shell_exec('command -v apkeep 2>/dev/null'));
        $apkeepFound = (is_file($binary) && is_executable($binary)) || ($which !== '' && is_executable($which));

        $allAccounts = $this->getAccountPool(false);
        $enabledAccounts = $this->getAccountPool(true);
        $hasCreds = count($enabledAccounts) > 0;

        $bridgeUrl = rtrim(trim((string) Setting::getValue('own_engine_bridge_url', 'http://127.0.0.1:8085')), '/');
        $bridgeOk = false;
        if ($bridgeUrl !== '' && filter_var($bridgeUrl, FILTER_VALIDATE_URL)) {
            try {
                $r = Http::timeout(2)->get($bridgeUrl . '/health');
                $bridgeOk = $r->successful();
            } catch (\Throwable) {
                $bridgeOk = false;
            }
        }

        return [
            'mode' => (string) Setting::getValue('download_engine_mode', 'hybrid_auto'),
            'apkeep_found' => $apkeepFound,
            'apkeep_path' => $apkeepFound ? (is_executable($binary) ? $binary : $which) : null,
            'google_creds_configured' => $hasCreds,
            'account_count' => count($allAccounts),
            'enabled_account_count' => count($enabledAccounts),
            'zip_extension_ready' => class_exists(ZipArchive::class),
            'bridge_url' => $bridgeUrl,
            'bridge_online' => $bridgeOk,
            'custom_api_enabled' => (string) Setting::getValue('custom_api_enabled', '0') === '1',
            'aptoide_enabled' => (string) Setting::getValue('provider_aptoide_enabled', '1') === '1',
            'fdroid_enabled' => (string) Setting::getValue('provider_fdroid_enabled', '1') === '1',
            'local_cache_count' => $this->countCachedFiles(),
        ];
    }

    protected function findLatestPackageArtifact(string $dir): ?string
    {
        if (! is_dir($dir)) {
            return null;
        }
        $candidates = [];
        foreach (File::allFiles($dir) as $file) {
            $ext = strtolower($file->getExtension());
            if (in_array($ext, ['apks', 'xapk', 'apk', 'zip'], true) && $file->getSize() > 1024) {
                $candidates[] = $file->getPathname();
            }
        }
        if (empty($candidates)) {
            return null;
        }
        // Prefer bundled .apks/.xapk over individual split .apk files if both exist
        usort($candidates, function ($a, $b) {
            $aBundle = in_array(strtolower(pathinfo($a, PATHINFO_EXTENSION)), ['apks', 'xapk'], true) ? 1 : 0;
            $bBundle = in_array(strtolower(pathinfo($b, PATHINFO_EXTENSION)), ['apks', 'xapk'], true) ? 1 : 0;
            if ($aBundle !== $bBundle) {
                return $bBundle <=> $aBundle;
            }
            return filemtime($b) <=> filemtime($a);
        });
        return $candidates[0];
    }

    protected function buildLocalResult(string $absolutePath, string $providerLabel): array
    {
        $size = (int) filesize($absolutePath);
        $base = storage_path('app/');
        $relative = ltrim(str_replace($base, '', $absolutePath), '/\\');

        $version = null;
        if (preg_match('/@([0-9][0-9A-Za-z._-]*)\.(apk|xapk|apks)$/i', basename($absolutePath), $m)) {
            $version = $m[1];
        }

        $isSplitBundle = in_array(strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION)), ['apks', 'xapk'], true);

        return [
            'download_url' => self::LOCAL_PREFIX . $relative,
            'download_provider' => $isSplitBundle ? $providerLabel . ' (Split Bundle)' : $providerLabel,
            'version_name' => $version,
            'file_size_bytes' => $size,
            'file_size_human' => $this->formatBytes($size),
            'md5_checksum' => @md5_file($absolutePath) ?: null,
            'sha1_checksum' => @sha1_file($absolutePath) ?: null,
            'malware_status' => 'OFFICIAL GOOGLE PLAY',
        ];
    }

    protected function countCachedFiles(): int
    {
        $root = storage_path('app/apks');
        if (! is_dir($root)) {
            return 0;
        }
        return count(File::allFiles($root));
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        return number_format($bytes / 1024, 0) . ' KB';
    }
}
