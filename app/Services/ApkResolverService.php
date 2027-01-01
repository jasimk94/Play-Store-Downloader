<?php

namespace App\Services;

use App\Models\AppRecord;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ApkResolverService
{
    /**
     * Extract a valid Android package name from a Google Play Store URL, market URI, or raw package string.
     */
    public function extractPackageName(string $rawInput): ?string
    {
        $input = trim($rawInput);
        if ($input === '') {
            return null;
        }

        // Handle full Play Store URLs or market:// URLs
        if (str_contains($input, 'id=')) {
            $parsed = parse_url($input);
            if (! empty($parsed['query'])) {
                parse_str($parsed['query'], $params);
                if (! empty($params['id']) && is_string($params['id'])) {
                    $input = trim($params['id']);
                }
            } elseif (preg_match('/[?&]id=([a-zA-Z0-9._-]+)/', $input, $m)) {
                $input = $m[1];
            }
        }

        // Strip trailing slashes or whitespace
        $input = trim($input, " \t\n\r\0\x0B/");

        // Strict Android package name validation (e.g. com.whatsapp, org.telegram.messenger)
        if (preg_match('/^[a-zA-Z][a-zA-Z0-9_]*(\.[a-zA-Z0-9_]+)+$/', $input)) {
            return strtolower($input);
        }

        return null;
    }

    /**
     * Fetch metadata and direct APK download link from cache or live upstream providers.
     */
    public function fetchAndSync(string $packageName, array $options = [], bool $forceRefresh = false, bool $incrementSearch = false): AppRecord
    {
        $mode = (string) Setting::getValue('download_engine_mode', 'hybrid_auto');
        $existing = AppRecord::where('package_name', $packageName)->first();
        $ttlHours = max(1, (int) Setting::getValue('cache_ttl_hours', 6));

        $cacheMatchesMode = $existing ? $this->providerMatchesMode($existing, $mode) : false;

        $isFresh = $existing
            && $cacheMatchesMode
            && $existing->last_fetched_at
            && $existing->last_fetched_at->gt(now()->subHours($ttlHours))
            && ! empty($existing->effective_download_url);

        if ($isFresh && ! $forceRefresh) {
            if ($incrementSearch) {
                $existing->increment('search_count');
                $existing->update(['last_searched_at' => now()]);
            }
            return $existing->fresh();
        }

        $lang = $options['language'] ?? 'en';
        $data = [
            'package_name' => $packageName,
            'name' => $existing?->name ?: $this->humanizePackageName($packageName),
            'developer' => $existing?->developer,
            'developer_url' => $existing?->developer_url,
            'developer_icon' => $existing?->developer_icon,
            'category' => $existing?->category,
            'icon_url' => $existing?->icon_url,
            'version_name' => $existing?->version_name,
            'version_code' => $existing?->version_code,
            'file_size_bytes' => $existing?->file_size_bytes,
            'file_size_human' => $existing?->file_size_human,
            'rating' => $existing?->rating,
            'downloads_text' => $existing?->downloads_text,
            'updated_date_text' => $existing?->updated_date_text,
            'content_rating' => $existing?->content_rating,
            'is_free' => $existing?->is_free ?? true,
            'summary' => $existing?->summary,
            'description' => $existing?->description,
            'screenshots_json' => $existing?->screenshots_json,
            'download_url' => $existing?->manual_override_url ? $existing->download_url : null,
            'download_provider' => $existing?->manual_override_url ? $existing->download_provider : null,
            'md5_checksum' => $existing?->md5_checksum,
            'sha1_checksum' => $existing?->sha1_checksum,
            'malware_status' => $existing?->malware_status,
            'has_obb' => $existing?->has_obb ?? false,
            'obb_url' => $existing?->obb_url,
        ];

        $foundAnything = (bool) $existing;

        // 1. Live Google Play Store Metadata (title, icon, screenshots, rating, description, category)
        if ((string) Setting::getValue('provider_playstore_meta', '1') === '1') {
            $playMeta = $this->fetchPlayStoreMetadata($packageName, $lang);
            if ($playMeta) {
                $foundAnything = true;
                foreach ($playMeta as $k => $v) {
                    if ($v !== null && $v !== '') {
                        $data[$k] = $v;
                    }
                }
            }
        }

        $allowFallbackMirrors = (string) Setting::getValue('own_engine_fallback_mirrors', '1') === '1';
        $ownEngine = app(OwnPlayStoreService::class);
        $resolvedDownload = false;

        // Respect Admin Manual Override URL first if set on this package
        if ($existing && ! empty($existing->manual_override_url)) {
            $foundAnything = true;
            $resolvedDownload = true;
            $data['download_url'] = $existing->manual_override_url;
            $data['download_provider'] = 'Admin Verified Direct Link';
        }

        // 2. Own Direct Google Play System (`own_playstore` or `hybrid_auto`)
        if (! $resolvedDownload && in_array($mode, ['own_playstore', 'hybrid_auto'], true)) {
            $own = $ownEngine->resolve($packageName, $options, $forceRefresh);
            if ($own && ! empty($own['download_url'])) {
                $foundAnything = true;
                $resolvedDownload = true;
                foreach ($own as $k => $v) {
                    if ($v !== null && $v !== '') {
                        $data[$k] = $v;
                    }
                }
            }
        }

        // 3. External / Custom API (`external_api` or `hybrid_auto`)
        if (! $resolvedDownload && in_array($mode, ['external_api', 'hybrid_auto'], true)) {
            $apiEnabled = ($mode === 'external_api') || (string) Setting::getValue('custom_api_enabled', '0') === '1';
            if ($apiEnabled) {
                $custom = $this->resolveViaCustomApi($packageName, $options);
                if ($custom && ! empty($custom['download_url'])) {
                    $foundAnything = true;
                    $resolvedDownload = true;
                    $data = array_merge($data, array_filter($custom, fn ($v) => $v !== null && $v !== ''));
                }
            }
        }

        // 4. Built-in Direct CDN Mirrors (Aptoide + F-Droid)
        $shouldTryMirrors = in_array($mode, ['builtin_mirrors', 'hybrid_auto'], true)
            || (in_array($mode, ['own_playstore', 'external_api'], true) && $allowFallbackMirrors);

        if (! $resolvedDownload && $shouldTryMirrors && (string) Setting::getValue('provider_aptoide_enabled', '1') === '1') {
            $aptoide = $this->resolveViaAptoide($packageName);
            if ($aptoide && ! empty($aptoide['download_url'])) {
                $foundAnything = true;
                $resolvedDownload = true;
                foreach ($aptoide as $k => $v) {
                    if (in_array($k, ['name', 'icon_url', 'developer', 'summary', 'description'], true) && ! empty($data[$k]) && ! $this->looksLikePackageName($data[$k])) {
                        continue;
                    }
                    if ($v !== null && $v !== '') {
                        $data[$k] = $v;
                    }
                }
            }
        }

        if (! $resolvedDownload && $shouldTryMirrors && (string) Setting::getValue('provider_fdroid_enabled', '1') === '1') {
            $fdroid = $this->resolveViaFdroid($packageName);
            if ($fdroid && ! empty($fdroid['download_url'])) {
                $foundAnything = true;
                $resolvedDownload = true;
                foreach ($fdroid as $k => $v) {
                    if ($v !== null && $v !== '') {
                        $data[$k] = $v;
                    }
                }
            }
        }

        if (! $foundAnything) {
            throw new \RuntimeException("App \"{$packageName}\" was not found on Google Play Store or configured APK providers.");
        }

        $record = AppRecord::updateOrCreate(
            ['package_name' => $packageName],
            array_merge($data, [
                'last_fetched_at' => now(),
                'last_searched_at' => now(),
            ])
        );

        if ($incrementSearch || ! $existing) {
            $record->increment('search_count');
        }

        return $record->fresh();
    }

    /**
     * Test whichever engine mode is currently selected in Admin Panel.
     */
    public function testActiveEngine(string $packageName): array
    {
        $mode = (string) Setting::getValue('download_engine_mode', 'hybrid_auto');

        if ($mode === 'own_playstore') {
            return app(OwnPlayStoreService::class)->testPackage($packageName);
        }

        if ($mode === 'external_api') {
            $url = trim((string) Setting::getValue('custom_api_url', ''));
            if ($url === '') {
                return ['ok' => false, 'message' => 'Custom API Endpoint URL is empty. Enter it below and save first.'];
            }
            $res = $this->resolveViaCustomApi($packageName, []);
            if ($res && ! empty($res['download_url'])) {
                return ['ok' => true, 'message' => 'External API resolved a direct link!', 'details' => $res];
            }
            return ['ok' => false, 'message' => 'External API did not return a valid download_url for ' . $packageName . '.'];
        }

        if ($mode === 'builtin_mirrors') {
            $res = $this->resolveViaAptoide($packageName) ?: $this->resolveViaFdroid($packageName);
            if ($res && ! empty($res['download_url'])) {
                return ['ok' => true, 'message' => 'Built-in direct mirror resolved a live link!', 'details' => $res];
            }
            return ['ok' => false, 'message' => "Package {$packageName} was not found on Aptoide or F-Droid mirrors. (New Play Store–only apps require Own Direct Play Store Engine.)"];
        }

        // hybrid_auto: test complete chain
        try {
            $app = $this->fetchAndSync($packageName, [], true, false);
            if ($app->effective_download_url) {
                return [
                    'ok' => true,
                    'message' => 'Hybrid engine resolved the app!',
                    'details' => [
                        'download_provider' => $app->effective_provider,
                        'file_size_human' => $app->file_size_human ?: 'Auto-detected',
                        'download_url' => $app->effective_download_url,
                    ],
                ];
            }
            return ['ok' => false, 'message' => 'App metadata found on Play Store, but no download engine returned an APK link yet. Configure Own Engine or External API below.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    protected function providerMatchesMode(AppRecord $app, string $mode): bool
    {
        if (! empty($app->manual_override_url)) {
            return true;
        }
        $provider = strtolower((string) $app->download_provider);
        if ($mode === 'own_playstore') {
            return str_contains($provider, 'own') || str_contains($provider, 'google play');
        }
        if ($mode === 'external_api') {
            return str_contains($provider, 'custom') || str_contains($provider, 'api');
        }
        if ($mode === 'builtin_mirrors') {
            return str_contains($provider, 'aptoide') || str_contains($provider, 'f-droid');
        }
        return true;
    }

    /**
     * Fetch public metadata directly from Google Play Store HTML (no login/API key required).
     */
    protected function fetchPlayStoreMetadata(string $packageName, string $lang = 'en'): ?array
    {
        try {
            $url = 'https://play.google.com/store/apps/details?id=' . urlencode($packageName) . '&hl=' . urlencode($lang) . '&gl=US';
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
                'Accept-Language' => 'en-US,en;q=0.9',
            ])->timeout(8)->get($url);

            if (! $response->successful()) {
                return null;
            }

            $html = $response->body();
            $meta = [];

            // Parse JSON-LD structured data block (cleanest official source)
            if (preg_match('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $jsonMatch)) {
                $ld = json_decode(html_entity_decode($jsonMatch[1], ENT_QUOTES | ENT_HTML5), true);
                if (is_array($ld)) {
                    $meta['name'] = $ld['name'] ?? null;
                    $meta['developer'] = $ld['author']['name'] ?? null;
                    $meta['developer_url'] = $ld['author']['url'] ?? null;
                    if (! empty($ld['applicationCategory'])) {
                        $meta['category'] = Str::headline(strtolower((string) $ld['applicationCategory']));
                    }
                    $meta['content_rating'] = $ld['contentRating'] ?? null;
                    $meta['summary'] = $ld['description'] ?? null;
                    if (! empty($ld['image']) && is_string($ld['image'])) {
                        $meta['icon_url'] = $ld['image'];
                    }
                    if (! empty($ld['aggregateRating']['ratingValue'])) {
                        $meta['rating'] = round((float) $ld['aggregateRating']['ratingValue'], 2);
                    }
                    if (isset($ld['offers'][0]['price'])) {
                        $meta['is_free'] = ((float) $ld['offers'][0]['price']) == 0.0;
                    }
                }
            }

            // Full description (converted to clean plain text with preserved paragraphs)
            if (preg_match('/data-g-id="description"[^>]*>(.*?)<\/div>/s', $html, $dm)) {
                $rawDesc = preg_replace('/<br\s*\/?>/i', "\n", $dm[1]);
                $cleanDesc = trim(html_entity_decode(strip_tags($rawDesc), ENT_QUOTES | ENT_HTML5));
                if ($cleanDesc !== '') {
                    $meta['description'] = Str::limit($cleanDesc, 4500, '');
                }
            }

            // Updated on date
            if (preg_match('/Updated on<\/div><div[^>]*>([^<]+)<\/div>/i', $html, $um)) {
                $meta['updated_date_text'] = trim(html_entity_decode($um[1], ENT_QUOTES | ENT_HTML5));
            }

            // Official Downloads count (e.g. 10B+, 100M+)
            if (preg_match('/>([0-9.,]+[KMB+]+)\s*<\/div><div[^>]*>Downloads<\/div>/i', $html, $dlm)) {
                $meta['downloads_text'] = trim($dlm[1]);
            }

            // Real Play Store Screenshots (preserving natural portrait or landscape aspect ratio)
            $screenshots = [];
            $iconBase = ! empty($meta['icon_url']) ? preg_replace('/=.*$/', '', $meta['icon_url']) : '';

            if (preg_match_all('/data-screenshot-index="\d+"[^>]*>.*?<img[^>]+src="(https:\/\/play-lh\.googleusercontent\.com\/[^"]+)"/s', $html, $sm)) {
                foreach ($sm[1] as $rawSrc) {
                    $cleanSrc = html_entity_decode($rawSrc, ENT_QUOTES | ENT_HTML5);
                    $baseSrc = preg_replace('/=w\d+-h\d+.*$/', '=w960', $cleanSrc);
                    if (! in_array($baseSrc, $screenshots, true)) {
                        $screenshots[] = $baseSrc;
                    }
                }
            }

            if (empty($screenshots) && preg_match_all('/(https:\/\/play-lh\.googleusercontent\.com\/[a-zA-Z0-9_-]+)=w(?:526|1052|720|416)-h\d+[^"\'\s<]*/i', $html, $sm2)) {
                foreach ($sm2[1] as $rawBase) {
                    if ($iconBase !== '' && $rawBase === $iconBase) {
                        continue;
                    }
                    $shotUrl = $rawBase . '=w960';
                    if (! in_array($shotUrl, $screenshots, true)) {
                        $screenshots[] = $shotUrl;
                    }
                    if (count($screenshots) >= 12) {
                        break;
                    }
                }
            }

            if (! empty($screenshots)) {
                $meta['screenshots_json'] = array_slice($screenshots, 0, 12);
            }

            // Fallback to OpenGraph meta tags
            if (empty($meta['name']) && preg_match('/property="og:title"\s+content="([^"]+)"/', $html, $m)) {
                $title = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
                $meta['name'] = preg_replace('/\s*-\s*Apps on Google Play$/i', '', $title);
            }
            if (empty($meta['icon_url']) && preg_match('/property="og:image"\s+content="([^"]+)"/', $html, $m)) {
                $meta['icon_url'] = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
            }
            if (empty($meta['summary']) && preg_match('/property="og:description"\s+content="([^"]+)"/', $html, $m)) {
                $meta['summary'] = Str::limit(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5), 320);
            }

            return ! empty($meta['name']) ? $meta : null;
        } catch (\Throwable $e) {
            Log::warning("Play Store metadata lookup failed for {$packageName}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Resolve direct APK download link via Aptoide public API (getMeta + exact search fallback).
     */
    protected function resolveViaAptoide(string $packageName): ?array
    {
        try {
            $res = Http::timeout(8)->get('https://ws75.aptoide.com/api/7/app/getMeta', [
                'package_name' => $packageName,
            ]);

            $node = null;
            if ($res->successful()) {
                $json = $res->json();
                if (($json['info']['status'] ?? '') === 'OK' && ! empty($json['data']['file']['path'])) {
                    $node = $json['data'];
                }
            }

            // Fallback to search endpoint with exact package-name match
            if (! $node) {
                $searchRes = Http::timeout(8)->get("https://ws75.aptoide.com/api/7/apps/search/query={$packageName}/limit=5");
                if ($searchRes->successful()) {
                    $list = $searchRes->json('datalist.list', []);
                    foreach ($list as $item) {
                        if (strtolower($item['package'] ?? '') === $packageName && ! empty($item['file']['path'])) {
                            $node = $item;
                            break;
                        }
                    }
                }
            }

            if (! $node || empty($node['file']['path'])) {
                return null;
            }

            $sizeBytes = isset($node['size']) ? (int) $node['size'] : (isset($node['file']['filesize']) ? (int) $node['file']['filesize'] : null);
            $downloadsRaw = $node['stats']['downloads'] ?? null;

            return [
                'name' => $node['name'] ?? null,
                'developer' => $node['developer']['name'] ?? null,
                'icon_url' => $node['icon'] ?? null,
                'version_name' => $node['file']['vername'] ?? null,
                'version_code' => isset($node['file']['vercode']) ? (string) $node['file']['vercode'] : null,
                'file_size_bytes' => $sizeBytes,
                'file_size_human' => $sizeBytes ? $this->formatBytes($sizeBytes) : null,
                'rating' => isset($node['stats']['rating']['avg']) && (float) $node['stats']['rating']['avg'] > 0
                    ? round((float) $node['stats']['rating']['avg'], 2)
                    : null,
                'downloads_text' => $downloadsRaw ? $this->formatDownloads((int) $downloadsRaw) : null,
                'download_url' => $node['file']['path'],
                'download_provider' => 'Aptoide Direct CDN',
                'md5_checksum' => $node['file']['md5sum'] ?? null,
                'malware_status' => $node['file']['malware']['rank'] ?? 'VERIFIED',
                'has_obb' => ! empty($node['obb']['main']['path']),
                'obb_url' => $node['obb']['main']['path'] ?? null,
            ];
        } catch (\Throwable $e) {
            Log::warning("Aptoide lookup failed for {$packageName}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Resolve open-source Android apps via F-Droid API v1.
     */
    protected function resolveViaFdroid(string $packageName): ?array
    {
        try {
            $res = Http::timeout(6)->get("https://f-droid.org/api/v1/packages/{$packageName}");
            if (! $res->successful()) {
                return null;
            }

            $data = $res->json();
            $versionCode = $data['suggestedVersionCode'] ?? ($data['packages'][0]['versionCode'] ?? null);
            $versionName = $data['packages'][0]['versionName'] ?? null;

            if (! $versionCode) {
                return null;
            }

            $apkUrl = "https://f-droid.org/repo/{$packageName}_{$versionCode}.apk";

            return [
                'version_code' => (string) $versionCode,
                'version_name' => $versionName,
                'download_url' => $apkUrl,
                'download_provider' => 'F-Droid Open Repository',
                'malware_status' => 'TRUSTED',
            ];
        } catch (\Throwable $e) {
            Log::warning("F-Droid lookup failed for {$packageName}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Resolve via admin-configured custom external API endpoint (apkeep / Aurora / Play microservice).
     */
    protected function resolveViaCustomApi(string $packageName, array $options = []): ?array
    {
        $template = trim((string) Setting::getValue('custom_api_url', ''));
        if ($template === '') {
            return null;
        }

        $endpoint = strtr($template, [
            '{package}' => urlencode($packageName),
            '{arch}' => urlencode($options['arch'] ?? 'arm64-v8a'),
            '{android}' => urlencode($options['android_version'] ?? 'default'),
            '{lang}' => urlencode($options['language'] ?? 'en'),
        ]);

        try {
            $client = Http::timeout(15);
            $token = trim((string) Setting::getValue('custom_api_key', ''));
            if ($token !== '') {
                $client = $client->withToken($token);
            }

            $res = $client->get($endpoint);
            if (! $res->successful()) {
                return null;
            }

            $json = $res->json();
            $url = $json['download_url'] ?? $json['url'] ?? $json['apk_url'] ?? null;
            if (! $url || ! filter_var($url, FILTER_VALIDATE_URL)) {
                return null;
            }

            return [
                'name' => $json['name'] ?? null,
                'version_name' => $json['version'] ?? $json['version_name'] ?? null,
                'version_code' => isset($json['version_code']) ? (string) $json['version_code'] : null,
                'file_size_bytes' => isset($json['size_bytes']) ? (int) $json['size_bytes'] : null,
                'file_size_human' => $json['size_human'] ?? (isset($json['size_bytes']) ? $this->formatBytes((int) $json['size_bytes']) : null),
                'download_url' => $url,
                'download_provider' => $json['provider'] ?? 'Custom API Provider',
                'md5_checksum' => $json['md5'] ?? null,
                'sha1_checksum' => $json['sha1'] ?? null,
                'malware_status' => 'VERIFIED',
            ];
        } catch (\Throwable $e) {
            Log::warning("Custom API lookup failed for {$packageName}: " . $e->getMessage());
            return null;
        }
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0) . ' KB';
        }
        return $bytes . ' B';
    }

    public function formatDownloads(int $count): string
    {
        if ($count >= 1000000000) {
            return round($count / 1000000000, 1) . 'B+';
        }
        if ($count >= 1000000) {
            return round($count / 1000000) . 'M+';
        }
        if ($count >= 1000) {
            return round($count / 1000) . 'K+';
        }
        return number_format($count) . '+';
    }

    protected function humanizePackageName(string $packageName): string
    {
        $parts = explode('.', $packageName);
        $last = end($parts);
        return Str::headline($last ?: $packageName);
    }

    protected function looksLikePackageName(string $value): bool
    {
        return (bool) preg_match('/^[a-z]+(\.[a-z0-9_]+)+$/i', trim($value));
    }
}
