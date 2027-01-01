<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(
        protected ApkResolverService $resolver
    ) {}

    public function dashboard(): View
    {
        $stats = [
            'apps_total' => AppRecord::count(),
            'searches_total' => (int) AppRecord::sum('search_count'),
            'downloads_total' => (int) AppRecord::sum('download_count'),
            'downloads_today' => DownloadLog::where('status', 'downloaded')->whereDate('created_at', today())->count(),
            'active_ads' => AdSlot::where('is_active', true)->count(),
            'total_ads' => AdSlot::count(),
            'countdown_seconds' => (int) Setting::getValue('countdown_seconds', 10),
            'overrides_count' => AppRecord::whereNotNull('manual_override_url')->where('manual_override_url', '!=', '')->count(),
            'open_reports' => \App\Models\AppReport::where('status', 'open')->count(),
        ];

        $topApps = AppRecord::orderByDesc('search_count')->limit(8)->get();
        $recentLogs = DownloadLog::with('app')->latest()->limit(10)->get();
        $engineHealth = app(\App\Services\OwnPlayStoreService::class)->healthStatus();

        return view('admin.dashboard', compact('stats', 'topApps', 'recentLogs', 'engineHealth'));
    }

    // ============ SETTINGS (General / Downloader / SEO / Sitemap / Maintenance) ============
    public function settings(string $group = 'general'): View
    {
        $allowed = ['general', 'downloader', 'security', 'seo', 'sitemap', 'ads_global', 'maintenance'];
        if (! in_array($group, $allowed, true)) {
            $group = 'general';
        }

        $groupLabels = [
            'general' => 'General & Branding',
            'downloader' => 'Own Engine & API Providers',
            'security' => 'Cloudflare Turnstile CAPTCHA',
            'seo' => 'SEO & Verification',
            'sitemap' => 'Sitemap & robots.txt',
            'ads_global' => 'Global Ads Options',
            'maintenance' => 'Maintenance Mode',
        ];

        $items = Setting::where('group', $group)->orderBy('id')->get();
        $ownSvc = app(\App\Services\OwnPlayStoreService::class);
        $engineHealth = $group === 'downloader' ? $ownSvc->healthStatus() : null;
        $accountPool = $group === 'downloader' ? $ownSvc->getAccountPool(false) : [];
        $bridgeSecret = $group === 'downloader' ? (string) Setting::getValue('own_engine_bridge_secret', '') : '';

        return view('admin.settings', compact('group', 'groupLabels', 'items', 'engineHealth', 'accountPool', 'bridgeSecret'));
    }

    public function updateSettings(Request $request, string $group): RedirectResponse
    {
        $oldMode = (string) Setting::getValue('download_engine_mode', 'hybrid_auto');
        $items = Setting::where('group', $group)->get();

        foreach ($items as $item) {
            if ($item->type === 'boolean') {
                $val = $request->has("settings.{$item->key}") ? '1' : '0';
                $item->update(['value' => $val]);
            } elseif ($item->type === 'password') {
                $input = (string) $request->input("settings.{$item->key}", '');
                if ($input !== '') {
                    $item->update(['value' => $input]);
                }
            } elseif ($request->has("settings.{$item->key}")) {
                $item->update(['value' => $request->input("settings.{$item->key}")]);
            }
        }

        Setting::flushCache();

        // When engine settings change, force fresh resolution on next lookup so the selected engine takes effect immediately!
        $newMode = (string) Setting::getValue('download_engine_mode', 'hybrid_auto');
        if ($group === 'downloader' && $oldMode !== $newMode) {
            AppRecord::whereNull('manual_override_url')->update(['last_fetched_at' => null]);
            return back()->with('success', "Switched engine mode to \"{$newMode}\" and cleared stale provider cache so it takes effect immediately.");
        }

        return back()->with('success', 'Settings saved and cache refreshed successfully.');
    }

    public function testOwnEngine(Request $request): RedirectResponse
    {
        $request->validate([
            'test_package' => 'required|string|max:191',
        ]);

        $pkg = $this->resolver->extractPackageName($request->input('test_package'));
        if (! $pkg) {
            return back()->with('error', 'Please enter a valid Google Play URL or package name to test.');
        }

        $activeMode = (string) Setting::getValue('download_engine_mode', 'hybrid_auto');
        $res = $this->resolver->testActiveEngine($pkg);

        if ($res['ok']) {
            $d = $res['details'] ?? [];
            $size = $d['file_size_human'] ?? 'verified';
            $prov = $d['download_provider'] ?? $activeMode;
            return back()->with('success', "[{$activeMode}] SUCCESS! {$pkg} ({$size}) resolved via {$prov}.");
        }

        return back()->with('error', "[{$activeMode}] Test Failed for {$pkg}: {$res['message']}");
    }

    public function saveAccountPool(Request $request): RedirectResponse
    {
        $pool = [];
        $seen = [];

        $emails = $request->input('accounts.email', []);
        $tokens = $request->input('accounts.aas_token', []);
        $labels = $request->input('accounts.label', []);
        $enabledFlags = $request->input('accounts.enabled', []);

        if (is_array($emails)) {
            foreach ($emails as $idx => $rawEmail) {
                $email = trim((string) $rawEmail);
                $token = trim((string) ($tokens[$idx] ?? ''));
                if ($email === '' || $token === '') {
                    continue;
                }
                $key = strtolower($email);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $pool[] = [
                    'label' => trim((string) ($labels[$idx] ?? '')) ?: $email,
                    'email' => $email,
                    'aas_token' => $token,
                    'enabled' => isset($enabledFlags[$idx]) && (string) $enabledFlags[$idx] === '1',
                ];
            }
        }

        // Optional bulk import (supports "email|aas_token" per line or export GOOGLE_EMAIL / GOOGLE_AAS_TOKEN pairs)
        $bulk = trim((string) $request->input('bulk_accounts', ''));
        if ($bulk !== '') {
            $pendingEmail = null;
            foreach (preg_split('/\r?\n/', $bulk) as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                if (preg_match('/GOOGLE_EMAIL\s*=\s*["\']?([^"\'\s]+)["\']?/i', $line, $em)) {
                    $pendingEmail = trim($em[1]);
                    continue;
                }
                if (preg_match('/GOOGLE_AAS_TOKEN\s*=\s*["\']?([^"\'\s]+)["\']?/i', $line, $tm) && $pendingEmail) {
                    $key = strtolower($pendingEmail);
                    if (! isset($seen[$key])) {
                        $seen[$key] = true;
                        $pool[] = [
                            'label' => $pendingEmail,
                            'email' => $pendingEmail,
                            'aas_token' => trim($tm[1]),
                            'enabled' => true,
                        ];
                    }
                    $pendingEmail = null;
                    continue;
                }
                $parts = preg_split('/[|,;\t]+/', $line, 2);
                if (count($parts) === 2) {
                    $e = trim($parts[0]);
                    $t = trim($parts[1]);
                    if ($e !== '' && $t !== '' && ! isset($seen[strtolower($e)])) {
                        $seen[strtolower($e)] = true;
                        $pool[] = [
                            'label' => $e,
                            'email' => $e,
                            'aas_token' => $t,
                            'enabled' => true,
                        ];
                    }
                }
            }
        }

        Setting::updateOrCreate(
            ['key' => 'own_engine_accounts_json'],
            [
                'group' => 'downloader',
                'type' => 'textarea',
                'label' => 'Google Play Account Pool (JSON)',
                'value' => json_encode($pool, JSON_UNESCAPED_SLASHES),
            ]
        );

        // Sync first enabled account to legacy single keys for backward compatibility
        $firstEnabled = collect($pool)->firstWhere('enabled', true);
        if ($firstEnabled) {
            Setting::updateOrCreate(['key' => 'own_engine_google_email'], ['group' => 'downloader', 'type' => 'text', 'label' => 'Google Account Email', 'value' => $firstEnabled['email']]);
            Setting::updateOrCreate(['key' => 'own_engine_aas_token'], ['group' => 'downloader', 'type' => 'password', 'label' => 'Google AAS Token', 'value' => $firstEnabled['aas_token']]);
        }

        if ($request->filled('bridge_secret')) {
            Setting::updateOrCreate(
                ['key' => 'own_engine_bridge_secret'],
                ['group' => 'downloader', 'type' => 'password', 'label' => 'Local Bridge Secret (BRIDGE_SECRET)', 'value' => trim((string) $request->input('bridge_secret'))]
            );
        }

        if ($request->filled('bridge_url')) {
            Setting::updateOrCreate(
                ['key' => 'own_engine_bridge_url'],
                ['group' => 'downloader', 'type' => 'text', 'label' => 'Local Bridge URL', 'value' => rtrim(trim((string) $request->input('bridge_url')), '/')]
            );
        }

        Setting::flushCache();

        return back()->with('success', 'Saved ' . count($pool) . ' Google Play account(s) & bridge credentials! Round-robin rotation and failover are now active.');
    }

    public function testSingleAccount(Request $request)
    {
        $request->validate([
            'email' => 'required|string|max:191',
            'aas_token' => 'required|string|max:2048',
            'test_package' => 'nullable|string|max:191',
        ]);

        $pkg = $this->resolver->extractPackageName($request->input('test_package') ?: 'com.whatsapp') ?: 'com.whatsapp';
        $res = app(\App\Services\OwnPlayStoreService::class)->testAccount(
            (string) $request->input('email'),
            (string) $request->input('aas_token'),
            $pkg
        );

        if ($request->wantsJson()) {
            return response()->json($res, $res['ok'] ? 200 : 422);
        }

        return back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    // ============ ADS MANAGER ============
    public function ads(): View
    {
        $slots = AdSlot::orderBy('sort_order')->get();
        $adsEnabled = (string) Setting::getValue('ads_enabled', '1') === '1';
        $showPlaceholders = (string) Setting::getValue('show_ad_placeholders', '1') === '1';

        return view('admin.ads', compact('slots', 'adsEnabled', 'showPlaceholders'));
    }

    public function updateAd(Request $request, AdSlot $adSlot): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'nullable|string',
            'display_delay_seconds' => 'nullable|integer|min:0|max:120',
            'device_target' => 'required|in:all,desktop,mobile',
        ]);

        $adSlot->update([
            'code' => $validated['code'],
            'is_active' => $request->boolean('is_active'),
            'display_delay_seconds' => (int) ($validated['display_delay_seconds'] ?? 0),
            'device_target' => $validated['device_target'],
        ]);

        AdSlot::flushCache();

        return back()->with('success', "Ad slot \"{$adSlot->name}\" updated successfully.");
    }

    public function toggleGlobalAds(Request $request): RedirectResponse
    {
        Setting::setValue('ads_enabled', $request->boolean('ads_enabled'));
        Setting::setValue('show_ad_placeholders', $request->boolean('show_ad_placeholders'));

        return back()->with('success', 'Global advertising settings updated.');
    }

    // ============ APPS / RECENT SEARCHES / DIRECT LINK OVERRIDES ============
    public function apps(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $apps = AppRecord::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('package_name', 'like', "%{$q}%")
                    ->orWhere('developer', 'like', "%{$q}%");
            })
            ->orderByDesc('last_searched_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.apps', compact('apps', 'q'));
    }

    public function storeApp(Request $request): RedirectResponse
    {
        $request->validate([
            'package_name' => 'required|string|max:191',
            'manual_override_url' => 'nullable|url|max:1000',
            'name' => 'nullable|string|max:200',
        ]);

        $pkg = $this->resolver->extractPackageName($request->input('package_name'));
        if (! $pkg) {
            return back()->with('error', 'Invalid Google Play URL or package name.');
        }

        try {
            $app = $this->resolver->fetchAndSync($pkg, [], true, false);
        } catch (\Throwable) {
            $app = AppRecord::firstOrCreate(
                ['package_name' => $pkg],
                ['name' => $request->input('name') ?: Str::headline(last(explode('.', $pkg)))]
            );
        }

        $updates = [
            'is_featured' => $request->boolean('is_featured'),
            'is_hidden' => $request->boolean('is_hidden'),
        ];

        if ($request->filled('manual_override_url')) {
            $updates['manual_override_url'] = $request->input('manual_override_url');
            $updates['download_provider'] = 'Admin Verified Direct Link';
        }
        if ($request->filled('name')) {
            $updates['name'] = $request->input('name');
        }

        $app->update($updates);

        return back()->with('success', "App \"{$app->name}\" saved/synced successfully.");
    }

    public function updateApp(Request $request, AppRecord $app): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:200',
            'manual_override_url' => 'nullable|url|max:1000',
            'version_name' => 'nullable|string|max:80',
            'file_size_human' => 'nullable|string|max:40',
        ]);

        $app->update([
            'name' => $request->input('name'),
            'manual_override_url' => $request->input('manual_override_url') ?: null,
            'version_name' => $request->input('version_name') ?: $app->version_name,
            'file_size_human' => $request->input('file_size_human') ?: $app->file_size_human,
            'is_featured' => $request->boolean('is_featured'),
            'is_hidden' => $request->boolean('is_hidden'),
        ]);

        return back()->with('success', "Updated {$app->package_name}.");
    }

    public function refreshApp(AppRecord $app): RedirectResponse
    {
        try {
            $this->resolver->fetchAndSync($app->package_name, [], true, false);
            return back()->with('success', "Refreshed metadata & direct link for {$app->package_name}.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Refresh failed: ' . $e->getMessage());
        }
    }

    public function deleteApp(AppRecord $app): RedirectResponse
    {
        $pkg = $app->package_name;
        $app->delete();
        return back()->with('success', "Deleted {$pkg} from index.");
    }

    // ============ FAQS ============
    public function faqs(): View
    {
        $faqs = Faq::orderBy('sort_order')->get();
        return view('admin.faqs', compact('faqs'));
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|string',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        Faq::create([
            'question' => $data['question'],
            'answer' => $data['answer'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'FAQ added.');
    }

    public function updateFaq(Request $request, Faq $faq): RedirectResponse
    {
        $data = $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|string',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $faq->update([
            'question' => $data['question'],
            'answer' => $data['answer'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'FAQ updated.');
    }

    public function deleteFaq(Faq $faq): RedirectResponse
    {
        $faq->delete();
        return back()->with('success', 'FAQ deleted.');
    }

    // ============ PAGES (Privacy, Terms, DMCA, Guides) ============
    public function pages(): View
    {
        $pages = Page::orderBy('sort_order')->get();
        return view('admin.pages', compact('pages'));
    }

    public function storePage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'slug' => 'required|string|max:160|unique:pages,slug',
            'content' => 'required|string',
            'meta_title' => 'nullable|string|max:200',
            'meta_description' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        Page::create([
            'title' => $data['title'],
            'slug' => Str::slug($data['slug']),
            'content' => $data['content'],
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'show_in_footer' => $request->boolean('show_in_footer', true),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Page created.');
    }

    public function updatePage(Request $request, Page $page): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'slug' => 'required|string|max:160|unique:pages,slug,' . $page->id,
            'content' => 'required|string',
            'meta_title' => 'nullable|string|max:200',
            'meta_description' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $page->update([
            'title' => $data['title'],
            'slug' => Str::slug($data['slug']),
            'content' => $data['content'],
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'show_in_footer' => $request->boolean('show_in_footer'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Page updated.');
    }

    public function deletePage(Page $page): RedirectResponse
    {
        $page->delete();
        return back()->with('success', 'Page deleted.');
    }

    // ============ LOGS & TOOLS ============
    public function logs(): View
    {
        $logs = DownloadLog::with('app')->latest()->paginate(30);
        return view('admin.logs', compact('logs'));
    }

    public function clearCache(): RedirectResponse
    {
        Setting::flushCache();
        AdSlot::flushCache();
        Artisan::call('view:clear');
        DownloadToken::where('expires_at', '<', now())->delete();

        return back()->with('success', 'Application cache, view cache, and expired download tokens cleared.');
    }

    public function regenerateSitemap(): RedirectResponse
    {
        $baseUrl = rtrim((string) (Setting::getValue('canonical_base_url') ?: url('/')), '/');
        return back()->with('success', "Dynamic sitemap is live and up-to-date at {$baseUrl}/sitemap.xml");
    }

    // ============ REPORTS INBOX ============
    public function reports(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $reports = \App\Models\AppReport::with('app')
            ->when(in_array($status, ['open', 'resolved', 'dismissed'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.reports', compact('reports', 'status'));
    }

    public function updateReport(Request $request, \App\Models\AppReport $report): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:open,resolved,dismissed',
        ]);
        $report->update(['status' => $data['status']]);
        return back()->with('success', "Report #{$report->id} marked as {$data['status']}.");
    }

    public function deleteReport(\App\Models\AppReport $report): RedirectResponse
    {
        $report->delete();
        return back()->with('success', 'Report deleted.');
    }

    // ============ CSV EXPORTS ============
    public function exportAppsCsv()
    {
        $apps = AppRecord::orderByDesc('search_count')->get();
        return response()->streamDownload(function () use ($apps) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Package', 'Name', 'Developer', 'Version', 'Size', 'Rating', 'Provider', 'Searches', 'Downloads', 'Featured', 'Hidden']);
            foreach ($apps as $a) {
                fputcsv($out, [
                    $a->id, $a->package_name, $a->name, $a->developer, $a->version_name,
                    $a->file_size_human, $a->rating, $a->effective_provider,
                    $a->search_count, $a->download_count, $a->is_featured ? '1' : '0', $a->is_hidden ? '1' : '0',
                ]);
            }
            fclose($out);
        }, 'apkflow-apps-' . date('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function exportLogsCsv()
    {
        $logs = DownloadLog::latest()->limit(5000)->get();
        return response()->streamDownload(function () use ($logs) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Timestamp', 'Package', 'Provider', 'Device', 'Arch', 'Android', 'Status', 'IP']);
            foreach ($logs as $l) {
                fputcsv($out, [
                    $l->id, $l->created_at?->toDateTimeString(), $l->package_name, $l->source_provider,
                    $l->device_type, $l->arch, $l->android_version, $l->status, $l->ip_address,
                ]);
            }
            fclose($out);
        }, 'apkflow-logs-' . date('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    // ============ DEDICATED APK BUNDLE INSTALLER MANAGER ============
    public function installer(): View
    {
        $uploadedPath = (string) Setting::getValue('installer_uploaded_path', '');
        $hasUploadedFile = $uploadedPath !== '' && is_file(storage_path('app/' . $uploadedPath));
        $settings = Setting::where('group', 'installer')->pluck('value', 'key');

        return view('admin.installer', compact('settings', 'hasUploadedFile'));
    }

    public function updateInstaller(Request $request): RedirectResponse
    {
        $request->validate([
            'installer_title' => 'required|string|max:160',
            'installer_subtitle' => 'nullable|string|max:500',
            'installer_version' => 'required|string|max:40',
            'installer_size_label' => 'nullable|string|max:40',
            'installer_min_android' => 'nullable|string|max:60',
            'installer_sha256' => 'nullable|string|max:100',
            'installer_source_mode' => 'required|in:external_url,uploaded_file',
            'installer_file_url' => 'nullable|url|max:1000',
            'installer_features' => 'nullable|string|max:2000',
            'installer_changelog' => 'nullable|string|max:3000',
            'installer_apk' => 'nullable|file|max:153600', // up to 150MB
        ]);

        Setting::setValue('installer_enabled', $request->boolean('installer_enabled'));
        Setting::setValue('installer_title', $request->input('installer_title'));
        Setting::setValue('installer_subtitle', $request->input('installer_subtitle', ''));
        Setting::setValue('installer_version', $request->input('installer_version'));
        Setting::setValue('installer_size_label', $request->input('installer_size_label', ''));
        Setting::setValue('installer_min_android', $request->input('installer_min_android', 'Android 6.0+'));
        Setting::setValue('installer_sha256', $request->input('installer_sha256', ''));
        Setting::setValue('installer_source_mode', $request->input('installer_source_mode'));
        Setting::setValue('installer_file_url', $request->input('installer_file_url', ''));
        Setting::setValue('installer_features', $request->input('installer_features', ''));
        Setting::setValue('installer_changelog', $request->input('installer_changelog', ''));

        if ($request->hasFile('installer_apk')) {
            $file = $request->file('installer_apk');
            $ext = strtolower($file->getClientOriginalExtension());
            if (! in_array($ext, ['apk', 'xapk', 'apks'], true)) {
                return back()->with('error', 'Please upload a valid .apk, .xapk, or .apks installer file.');
            }

            // Delete previous uploaded file if any
            $oldPath = (string) Setting::getValue('installer_uploaded_path', '');
            if ($oldPath !== '' && ! str_contains($oldPath, '..') && is_file(storage_path('app/' . $oldPath))) {
                @unlink(storage_path('app/' . $oldPath));
            }

            $dir = storage_path('app/installer');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'bundle-installer-' . time() . '.' . $ext;
            $file->move($dir, $filename);
            $fullPath = $dir . DIRECTORY_SEPARATOR . $filename;

            Setting::setValue('installer_uploaded_path', 'installer/' . $filename);
            Setting::setValue('installer_size_label', $this->resolver->formatBytes((int) filesize($fullPath)));
            Setting::setValue('installer_sha256', (string) @hash_file('sha256', $fullPath));
            Setting::setValue('installer_source_mode', 'uploaded_file');
        }

        Setting::flushCache();

        return back()->with('success', 'APK Bundle Installer page updated successfully!');
    }

    public function deleteInstallerFile(): RedirectResponse
    {
        $oldPath = (string) Setting::getValue('installer_uploaded_path', '');
        if ($oldPath !== '' && ! str_contains($oldPath, '..') && is_file(storage_path('app/' . $oldPath))) {
            @unlink(storage_path('app/' . $oldPath));
        }
        Setting::setValue('installer_uploaded_path', '');
        Setting::flushCache();

        return back()->with('success', 'Uploaded installer file removed.');
    }

    // ============ ADMIN PROFILE ============
    public function profile(): View
    {
        return view('admin.profile', ['user' => auth()->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'new_password' => 'nullable|string|min:8|confirmed',
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        if (! empty($data['new_password'])) {
            $user->password = Hash::make($data['new_password']);
        }
        $user->save();

        return back()->with('success', 'Admin profile updated.');
    }
}
