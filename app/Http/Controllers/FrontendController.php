<?php

namespace App\Http\Controllers;

use App\Models\AdSlot;
use App\Models\AppRecord;
use App\Models\DownloadLog;
use App\Models\DownloadToken;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Setting;
use App\Services\ApkResolverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FrontendController extends Controller
{
    public function __construct(
        protected ApkResolverService $resolver
    ) {}

    public function index(Request $request): View
    {
        if ($this->isMaintenanceBlocked($request)) {
            return view('frontend.maintenance');
        }

        $recentLimit = max(4, min(24, (int) Setting::getValue('recent_searches_limit', 8)));
        $recentApps = AppRecord::query()
            ->where('is_hidden', false)
            ->orderByDesc('last_searched_at')
            ->orderByDesc('search_count')
            ->limit($recentLimit)
            ->get();

        $trendingApps = AppRecord::query()
            ->where('is_hidden', false)
            ->orderByDesc('download_count')
            ->orderByDesc('search_count')
            ->limit($recentLimit)
            ->get();

        $featuredApps = AppRecord::query()
            ->where('is_hidden', false)
            ->where('is_featured', true)
            ->orderByDesc('search_count')
            ->limit($recentLimit)
            ->get();

        $popularRaw = (string) Setting::getValue('popular_packages', '');
        $popularChips = collect(explode(',', $popularRaw))
            ->map(function ($entry) {
                $parts = explode('|', trim($entry));
                if (count($parts) === 2) {
                    return ['label' => trim($parts[0]), 'package' => trim($parts[1])];
                }
                return null;
            })
            ->filter()
            ->values();

        $faqs = Faq::where('is_active', true)->orderBy('sort_order')->get();

        return view('frontend.home', compact('recentApps', 'trendingApps', 'featuredApps', 'popularChips', 'faqs'));
    }

    public function lookup(Request $request): RedirectResponse
    {
        $request->validate([
            'query' => 'required|string|max:500',
            'device_type' => 'nullable|string|max:40',
            'arch' => 'nullable|string|max:40',
            'android_version' => 'nullable|string|max:40',
            'language' => 'nullable|string|max:20',
        ]);

        $packageName = $this->resolver->extractPackageName($request->input('query'));

        if (! $packageName) {
            return back()
                ->withInput()
                ->with('error', 'Please enter a valid Google Play Store URL (e.g. https://play.google.com/store/apps/details?id=com.whatsapp) or package name (e.g. com.whatsapp).');
        }

        $options = $request->only(['device_type', 'arch', 'android_version', 'language']);

        try {
            $app = $this->resolver->fetchAndSync($packageName, $options, false, true);
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->route('app.show', array_filter([
            'package' => $app->package_name,
            'device' => $options['device_type'] ?? null,
            'arch' => $options['arch'] ?? null,
            'android' => $options['android_version'] ?? null,
            'lang' => $options['language'] ?? null,
        ]));
    }

    public function showApp(string $package, Request $request): View
    {
        if ($this->isMaintenanceBlocked($request)) {
            return view('frontend.maintenance');
        }

        $packageName = $this->resolver->extractPackageName($package);
        abort_if(! $packageName, 404, 'Invalid package name.');

        $app = AppRecord::where('package_name', $packageName)->where('is_hidden', false)->first();

        if (! $app) {
            try {
                $app = $this->resolver->fetchAndSync($packageName, [
                    'language' => $request->query('lang', 'en'),
                ], false, true);
            } catch (\Throwable) {
                abort(404, 'App not found.');
            }
        }

        $relatedApps = AppRecord::where('is_hidden', false)
            ->where('id', '!=', $app->id)
            ->orderByDesc('last_searched_at')
            ->limit(4)
            ->get();

        $options = [
            'device_type' => $request->query('device', 'Phone'),
            'arch' => $request->query('arch', 'arm64-v8a'),
            'android_version' => $request->query('android', 'Default'),
            'language' => $request->query('lang', 'en'),
        ];

        $countdownSeconds = max(0, (int) Setting::getValue('countdown_seconds', 10));

        return view('frontend.app', compact('app', 'relatedApps', 'options', 'countdownSeconds'));
    }

    public function startProcessing(string $package, Request $request): RedirectResponse
    {
        $packageName = $this->resolver->extractPackageName($package);
        abort_if(! $packageName, 404);

        try {
            $app = $this->resolver->fetchAndSync($packageName, [
                'arch' => $request->input('arch', 'arm64-v8a'),
                'android_version' => $request->input('android_version', 'Default'),
                'language' => $request->input('language', 'en'),
            ], false, false);
        } catch (\Throwable $e) {
            return redirect()->route('app.show', $packageName)
                ->with('error', $e->getMessage());
        }

        if ($app->is_hidden) {
            abort(404);
        }

        $targetUrl = $app->effective_download_url;
        if (! $targetUrl) {
            DownloadLog::create([
                'app_id' => $app->id,
                'package_name' => $app->package_name,
                'source_provider' => 'none',
                'device_type' => $request->input('device_type', 'Phone'),
                'arch' => $request->input('arch', 'arm64-v8a'),
                'android_version' => $request->input('android_version', 'Default'),
                'language' => $request->input('language', 'en'),
                'status' => 'failed',
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 500),
            ]);

            return redirect()->route('app.show', $app->package_name)
                ->with('error', 'No direct APK link is currently available for this package. An admin can add an override link or enable a custom API in the Admin Panel.');
        }

        $waitSeconds = max(0, min(60, (int) Setting::getValue('countdown_seconds', 10)));
        $expiryMinutes = max(5, (int) Setting::getValue('token_expiry_minutes', 30));

        $token = DownloadToken::create([
            'token' => Str::random(40),
            'app_id' => $app->id,
            'target_url' => $targetUrl,
            'provider_name' => $app->effective_provider,
            'device_type' => $request->input('device_type', 'Phone'),
            'arch' => $request->input('arch', 'arm64-v8a'),
            'android_version' => $request->input('android_version', 'Default'),
            'language' => $request->input('language', 'en'),
            'wait_seconds' => $waitSeconds,
            'ready_at' => now()->addSeconds($waitSeconds),
            'expires_at' => now()->addMinutes($expiryMinutes),
            'ip_address' => $request->ip(),
        ]);

        DownloadLog::create([
            'app_id' => $app->id,
            'package_name' => $app->package_name,
            'source_provider' => $app->effective_provider,
            'device_type' => $token->device_type,
            'arch' => $token->arch,
            'android_version' => $token->android_version,
            'language' => $token->language,
            'status' => 'generated',
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500),
        ]);

        return redirect()->route('download.processing', $token->token);
    }

    public function processing(string $token): View
    {
        $record = DownloadToken::with('app')->where('token', $token)->firstOrFail();

        if ($record->expires_at->isPast()) {
            abort(410, 'This download session has expired. Please generate a fresh link.');
        }

        $remaining = $record->secondsRemaining();
        $totalWait = max(1, $record->wait_seconds);
        $autoStart = (string) Setting::getValue('auto_start_download', '0') === '1';

        $turnstileSiteKey = trim((string) Setting::getValue('turnstile_site_key', ''));
        $turnstileSecretKey = trim((string) Setting::getValue('turnstile_secret_key', ''));
        $turnstileEnabled = (string) Setting::getValue('turnstile_enabled', '0') === '1'
            && $turnstileSiteKey !== ''
            && $turnstileSecretKey !== '';
        $turnstileTheme = (string) Setting::getValue('turnstile_theme', 'light');

        // Disable auto-start when CAPTCHA is required so user completes verification first
        if ($turnstileEnabled) {
            $autoStart = false;
        }

        return view('frontend.processing', [
            'token' => $record,
            'app' => $record->app,
            'remaining' => $remaining,
            'totalWait' => $totalWait,
            'autoStart' => $autoStart,
            'turnstileEnabled' => $turnstileEnabled,
            'turnstileSiteKey' => $turnstileSiteKey,
            'turnstileTheme' => $turnstileTheme,
        ]);
    }

    public function tokenStatus(string $token)
    {
        $record = DownloadToken::where('token', $token)->first();
        if (! $record || $record->expires_at->isPast()) {
            return response()->json(['expired' => true, 'ready' => false], 404);
        }

        return response()->json([
            'expired' => false,
            'ready' => $record->isReady(),
            'remaining' => $record->secondsRemaining(),
            'download_url' => $record->isReady() ? route('download.execute', $record->token) : null,
        ]);
    }

    public function download(string $token, Request $request)
    {
        $record = DownloadToken::with('app')->where('token', $token)->firstOrFail();

        if ($record->expires_at->isPast()) {
            return redirect()->route('app.show', $record->app->package_name)
                ->with('error', 'Download link expired. Please generate a new one.');
        }

        // Enforce server-side countdown protection
        if (! $record->isReady()) {
            return redirect()->route('download.processing', $record->token)
                ->with('info', 'Please wait for the countdown to finish before downloading.');
        }

        // Enforce Cloudflare Turnstile CAPTCHA on final download button if configured in Admin Panel
        $turnstileSiteKey = trim((string) Setting::getValue('turnstile_site_key', ''));
        $turnstileSecretKey = trim((string) Setting::getValue('turnstile_secret_key', ''));
        $turnstileEnabled = (string) Setting::getValue('turnstile_enabled', '0') === '1'
            && $turnstileSiteKey !== ''
            && $turnstileSecretKey !== '';

        if ($turnstileEnabled) {
            $cfResponse = (string) $request->input('cf-turnstile-response', '');
            if ($cfResponse === '') {
                return redirect()->route('download.processing', $record->token)
                    ->with('error', 'Please complete the Cloudflare security verification before downloading.');
            }

            try {
                $verify = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $turnstileSecretKey,
                    'response' => $cfResponse,
                    'remoteip' => $request->ip(),
                ]);

                if (! $verify->successful() || ! $verify->json('success')) {
                    return redirect()->route('download.processing', $record->token)
                        ->with('error', 'Security check failed or expired. Please verify again.');
                }
            } catch (\Throwable) {
                return redirect()->route('download.processing', $record->token)
                    ->with('error', 'Unable to verify Cloudflare CAPTCHA right now. Please try again.');
            }
        }

        if (! $record->downloaded_at) {
            $record->update(['downloaded_at' => now()]);
            $record->app->increment('download_count');

            DownloadLog::create([
                'app_id' => $record->app->id,
                'package_name' => $record->app->package_name,
                'source_provider' => $record->provider_name,
                'device_type' => $record->device_type,
                'arch' => $record->arch,
                'android_version' => $record->android_version,
                'language' => $record->language,
                'status' => 'downloaded',
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 500),
            ]);
        }

        // Serve APK downloaded by Own Direct Play Store Engine (`local://...`)
        if (str_starts_with($record->target_url, \App\Services\OwnPlayStoreService::LOCAL_PREFIX)) {
            $localPath = app(\App\Services\OwnPlayStoreService::class)->resolveLocalPath($record->target_url);
            if (! $localPath) {
                return redirect()->route('app.show', $record->app->package_name)
                    ->with('error', 'Local cached APK file was not found. Please regenerate the download link.');
            }
            $ext = strtolower(pathinfo($localPath, PATHINFO_EXTENSION)) ?: 'apk';
            $filename = Str::slug($record->app->package_name . '-' . ($record->app->version_name ?: 'latest')) . '.' . $ext;
            return response()->download($localPath, $filename, [
                'Content-Type' => 'application/vnd.android.package-archive',
            ]);
        }

        $mode = (string) Setting::getValue('proxy_download_mode', 'redirect');
        if ($mode === 'stream' && filter_var($record->target_url, FILTER_VALIDATE_URL)) {
            $filename = Str::slug($record->app->package_name . '-' . ($record->app->version_name ?: 'latest')) . '.apk';
            return response()->streamDownload(function () use ($record) {
                $stream = Http::timeout(120)->withOptions(['stream' => true])->get($record->target_url);
                $body = $stream->toPsrResponse()->getBody();
                while (! $body->eof()) {
                    echo $body->read(65536);
                    flush();
                }
            }, $filename, [
                'Content-Type' => 'application/vnd.android.package-archive',
            ]);
        }

        return redirect()->away($record->target_url);
    }

    public function page(string $slug, Request $request): View
    {
        if ($this->isMaintenanceBlocked($request)) {
            return view('frontend.maintenance');
        }

        $page = Page::where('slug', $slug)->where('is_active', true)->firstOrFail();
        return view('frontend.page', compact('page'));
    }

    public function sitemap(): Response
    {
        if ((string) Setting::getValue('sitemap_enabled', '1') !== '1') {
            abort(404);
        }

        $baseUrl = rtrim((string) (Setting::getValue('canonical_base_url') ?: url('/')), '/');
        $changefreq = (string) Setting::getValue('sitemap_changefreq', 'daily');
        $includePages = (string) Setting::getValue('sitemap_include_pages', '1') === '1';
        $includeApps = (string) Setting::getValue('sitemap_include_apps', '1') === '1';
        $maxApps = max(10, min(5000, (int) Setting::getValue('sitemap_max_apps', 500)));

        $urls = [
            ['loc' => $baseUrl . '/', 'lastmod' => now()->toAtomString(), 'changefreq' => 'hourly', 'priority' => '1.0'],
        ];

        if ((string) Setting::getValue('installer_enabled', '1') === '1') {
            $urls[] = [
                'loc' => $baseUrl . '/apk-installer',
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.9',
            ];
        }

        if ($includePages) {
            foreach (Page::where('is_active', true)->orderBy('sort_order')->get() as $p) {
                $urls[] = [
                    'loc' => $baseUrl . '/page/' . $p->slug,
                    'lastmod' => $p->updated_at->toAtomString(),
                    'changefreq' => 'monthly',
                    'priority' => '0.6',
                ];
            }
        }

        if ($includeApps) {
            $apps = AppRecord::where('is_hidden', false)
                ->orderByDesc('last_searched_at')
                ->limit($maxApps)
                ->get();
            foreach ($apps as $app) {
                $urls[] = [
                    'loc' => $baseUrl . '/app/' . $app->package_name,
                    'lastmod' => ($app->updated_at ?: now())->toAtomString(),
                    'changefreq' => $changefreq,
                    'priority' => '0.8',
                ];
            }
        }

        $xml = view('frontend.sitemap', compact('urls'))->render();
        return response($xml, 200)->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function robots(): Response
    {
        $baseUrl = rtrim((string) (Setting::getValue('canonical_base_url') ?: url('/')), '/');
        $content = (string) Setting::getValue(
            'robots_txt',
            "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /processing/\nDisallow: /download/\n\nSitemap: {site_url}/sitemap.xml"
        );
        $content = str_replace('{site_url}', $baseUrl, $content);

        return response($content, 200)->header('Content-Type', 'text/plain; charset=utf-8');
    }

    public function suggest(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $apps = AppRecord::query()
            ->where('is_hidden', false)
            ->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('package_name', 'like', "%{$q}%")
                    ->orWhere('developer', 'like', "%{$q}%");
            })
            ->orderByDesc('search_count')
            ->limit(6)
            ->get(['name', 'package_name', 'icon_url', 'version_name', 'file_size_human', 'rating']);

        return response()->json($apps->map(fn ($a) => [
            'name' => $a->name,
            'package' => $a->package_name,
            'icon' => $a->icon_url,
            'version' => $a->version_name,
            'size' => $a->file_size_human,
            'rating' => $a->rating ? number_format($a->rating, 1) : null,
            'url' => route('app.show', $a->package_name),
        ]));
    }

    public function qrCode(string $package): Response
    {
        $packageName = $this->resolver->extractPackageName($package);
        abort_if(! $packageName, 404);

        $url = route('app.show', $packageName);
        $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
            ->size(220)
            ->margin(1)
            ->color(12, 26, 20)
            ->backgroundColor(255, 255, 255)
            ->generate($url);

        return response((string) $svg, 200)
            ->header('Content-Type', 'image/svg+xml; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=86400');
    }

    public function submitReport(string $package, Request $request): RedirectResponse
    {
        $packageName = $this->resolver->extractPackageName($package);
        abort_if(! $packageName, 404);

        $data = $request->validate([
            'reason' => 'required|in:broken_link,outdated,wrong_app,dmca,other',
            'message' => 'nullable|string|max:600',
        ]);

        $app = AppRecord::where('package_name', $packageName)->first();

        \App\Models\AppReport::create([
            'app_id' => $app?->id,
            'package_name' => $packageName,
            'reason' => $data['reason'],
            'message' => $data['message'] ?? null,
            'status' => 'open',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'Thank you! Your report has been sent to the site administrator.');
    }

    public function installer(Request $request): View
    {
        if ($this->isMaintenanceBlocked($request)) {
            return view('frontend.maintenance');
        }

        if ((string) Setting::getValue('installer_enabled', '1') !== '1') {
            abort(404);
        }

        $sourceMode = (string) Setting::getValue('installer_source_mode', 'external_url');
        $uploadedPath = (string) Setting::getValue('installer_uploaded_path', '');
        $externalUrl = trim((string) Setting::getValue('installer_file_url', ''));

        $hasUploadedFile = $uploadedPath !== '' && is_file(storage_path('app/' . $uploadedPath));
        $hasExternalUrl = $externalUrl !== '' && filter_var($externalUrl, FILTER_VALIDATE_URL);

        $isAvailable = ($sourceMode === 'uploaded_file' && $hasUploadedFile)
            || ($sourceMode === 'external_url' && $hasExternalUrl)
            || $hasUploadedFile
            || $hasExternalUrl;

        $featuresRaw = (string) Setting::getValue('installer_features', '');
        $features = collect(preg_split('/\r?\n/', $featuresRaw))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();

        return view('frontend.installer', compact('isAvailable', 'sourceMode', 'hasUploadedFile', 'hasExternalUrl', 'features'));
    }

    public function downloadInstaller()
    {
        if ((string) Setting::getValue('installer_enabled', '1') !== '1') {
            abort(404);
        }

        $sourceMode = (string) Setting::getValue('installer_source_mode', 'external_url');
        $uploadedPath = (string) Setting::getValue('installer_uploaded_path', '');
        $externalUrl = trim((string) Setting::getValue('installer_file_url', ''));
        $version = Str::slug((string) Setting::getValue('installer_version', '1.0.0')) ?: 'latest';

        $fullPath = $uploadedPath !== '' ? storage_path('app/' . $uploadedPath) : '';
        $hasUploaded = $uploadedPath !== '' && ! str_contains($uploadedPath, '..') && is_file($fullPath);
        $hasExternal = $externalUrl !== '' && filter_var($externalUrl, FILTER_VALIDATE_URL);

        $serveUpload = ($sourceMode === 'uploaded_file' && $hasUploaded) || (! $hasExternal && $hasUploaded);
        $serveExternal = ($sourceMode === 'external_url' && $hasExternal) || (! $hasUploaded && $hasExternal);

        if (! $serveUpload && ! $serveExternal) {
            return redirect()->route('installer.show')
                ->with('info', 'The installer APK file or download link has not been added yet in the Admin Panel.');
        }

        // Increment installer download counter
        $current = (int) Setting::getValue('installer_download_count', 0);
        Setting::setValue('installer_download_count', (string) ($current + 1));

        if ($serveUpload) {
            $siteSlug = Str::slug((string) Setting::getValue('site_name', 'apkflow')) ?: 'apkflow';
            return response()->download($fullPath, "{$siteSlug}-installer-v{$version}.apk", [
                'Content-Type' => 'application/vnd.android.package-archive',
            ]);
        }

        return redirect()->away($externalUrl);
    }

    protected function isMaintenanceBlocked(Request $request): bool
    {
        if ((string) Setting::getValue('maintenance_mode', '0') !== '1') {
            return false;
        }
        return ! ($request->user() && $request->user()->is_admin);
    }
}
