<?php

namespace Database\Seeders;

use App\Models\AdSlot;
use App\Models\AppRecord;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default Admin Account (change password after first login!)
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@apkflow.local')],
            [
                'name' => 'Site Administrator',
                'password' => Hash::make(env('ADMIN_PASSWORD', 'admin12345')),
                'is_admin' => true,
            ]
        );

        // 2. A-to-Z Site Settings
        $settings = [
            // General
            ['group' => 'general', 'key' => 'site_name', 'value' => 'APKFlow', 'type' => 'text', 'label' => 'Site Name', 'description' => 'Displayed in header, footer, and titles.'],
            ['group' => 'general', 'key' => 'site_tagline', 'value' => 'Direct Play Store APK Downloader', 'type' => 'text', 'label' => 'Site Tagline', 'description' => 'Short tagline shown below logo or in metadata.'],
            ['group' => 'general', 'key' => 'hero_title', 'value' => 'Download APK Files Directly from Google Play', 'type' => 'text', 'label' => 'Hero Headline', 'description' => 'Main H1 title on the homepage.'],
            ['group' => 'general', 'key' => 'hero_subtitle', 'value' => 'Paste any Google Play Store link or package name (e.g. com.whatsapp) to fetch official app details and generate a fast, direct APK download link.', 'type' => 'textarea', 'label' => 'Hero Subtitle', 'description' => 'Supporting text under the main headline.'],
            ['group' => 'general', 'key' => 'popular_packages', 'value' => 'WhatsApp|com.whatsapp,TikTok|com.zhiliaoapp.musically,Instagram|com.instagram.android,Chrome|com.android.chrome,Telegram|org.telegram.messenger', 'type' => 'textarea', 'label' => 'Popular Quick Chips', 'description' => 'Comma-separated Label|package.name entries shown under the search box.'],
            ['group' => 'general', 'key' => 'footer_text', 'value' => 'A fast, reliable platform to look up and download free Android APK files from Google Play Store links or package names.', 'type' => 'textarea', 'label' => 'Footer About Text', 'description' => 'Short brand description in the footer.'],
            ['group' => 'general', 'key' => 'footer_disclaimer', 'value' => 'Google Play and the Google Play logo are trademarks of Google LLC. This site is not affiliated with, endorsed by, or sponsored by Google LLC. Only free Android apps are supported.', 'type' => 'textarea', 'label' => 'Footer Legal Disclaimer', 'description' => 'Trademark notice shown at the bottom of every page.'],
            ['group' => 'general', 'key' => 'contact_email', 'value' => 'support@apkflow.local', 'type' => 'text', 'label' => 'Contact Email', 'description' => 'Shown on contact/DMCA instructions.'],
            ['group' => 'general', 'key' => 'logo_url', 'value' => '', 'type' => 'text', 'label' => 'Custom Logo URL', 'description' => 'Optional image URL. Leave blank to use the built-in vector mark.'],
            ['group' => 'general', 'key' => 'favicon_url', 'value' => '', 'type' => 'text', 'label' => 'Favicon URL', 'description' => 'Optional favicon path or URL.'],
            ['group' => 'general', 'key' => 'primary_color', 'value' => '#059669', 'type' => 'text', 'label' => 'Primary Accent Color (Hex)', 'description' => 'Default emerald accent (#059669). Used across buttons and highlights.'],
            ['group' => 'general', 'key' => 'copyright_text', 'value' => '© 2026 APKFlow. All rights reserved.', 'type' => 'text', 'label' => 'Copyright Line', 'description' => 'Footer copyright notice.'],
            ['group' => 'general', 'key' => 'announcement_enabled', 'value' => '0', 'type' => 'boolean', 'label' => 'Show Top Announcement Bar', 'description' => 'Displays a slim announcement strip above the navbar for updates or notices.'],
            ['group' => 'general', 'key' => 'announcement_text', 'value' => 'Direct APK downloads are fast, free, and require no login!', 'type' => 'text', 'label' => 'Announcement Bar Text', 'description' => 'Short single-line notice shown at the top of the site.'],
            ['group' => 'general', 'key' => 'announcement_url', 'value' => '', 'type' => 'text', 'label' => 'Announcement Bar Link (Optional)', 'description' => 'Clicking the announcement opens this URL if provided.'],
            ['group' => 'general', 'key' => 'enable_dark_mode_toggle', 'value' => '1', 'type' => 'boolean', 'label' => 'Enable Dark / Light Mode Toggle', 'description' => 'Adds a theme switcher icon in the top navigation bar.'],
            ['group' => 'general', 'key' => 'enable_qr_code', 'value' => '1', 'type' => 'boolean', 'label' => 'Enable "Scan on Phone" QR Code', 'description' => 'Shows an offline SVG QR code button on App Details pages for easy phone downloads.'],
            ['group' => 'general', 'key' => 'enable_share_buttons', 'value' => '1', 'type' => 'boolean', 'label' => 'Enable App Share & Copy Link Buttons', 'description' => 'Allows visitors to share or copy app download links in one tap.'],
            ['group' => 'general', 'key' => 'enable_report_button', 'value' => '1', 'type' => 'boolean', 'label' => 'Enable Report Broken Link / DMCA Modal', 'description' => 'Lets visitors report outdated or broken links directly into your Admin Reports inbox.'],
            ['group' => 'general', 'key' => 'social_telegram', 'value' => '', 'type' => 'text', 'label' => 'Telegram Channel URL', 'description' => 'Optional footer link.'],
            ['group' => 'general', 'key' => 'social_facebook', 'value' => '', 'type' => 'text', 'label' => 'Facebook Page URL', 'description' => 'Optional footer link.'],
            ['group' => 'general', 'key' => 'social_youtube', 'value' => '', 'type' => 'text', 'label' => 'YouTube Channel URL', 'description' => 'Optional footer link.'],
            ['group' => 'general', 'key' => 'social_twitter', 'value' => '', 'type' => 'text', 'label' => 'X / Twitter Profile URL', 'description' => 'Optional footer link.'],

            // Downloader & Engine Mode (Own Direct Play Store vs External API vs Hybrid)
            ['group' => 'downloader', 'key' => 'download_engine_mode', 'value' => 'hybrid_auto', 'type' => 'select', 'label' => 'Download Engine Mode', 'description' => 'Choose own_playstore (Own Direct Google Play System, no 3rd-party API), external_api (Custom API), or hybrid_auto (Own System first with automatic fallback).'],
            ['group' => 'downloader', 'key' => 'own_engine_driver', 'value' => 'apkeep_cli', 'type' => 'select', 'label' => 'Own Engine Driver', 'description' => 'apkeep_cli runs apkeep directly on this server; local_bridge calls tools/playstore-bridge/server.py over localhost.'],
            ['group' => 'downloader', 'key' => 'own_engine_binary_path', 'value' => '/usr/local/bin/apkeep', 'type' => 'text', 'label' => 'Own Engine Binary Path (apkeep)', 'description' => 'Absolute path to the apkeep binary on your server/VPS.'],
            ['group' => 'downloader', 'key' => 'own_engine_google_email', 'value' => '', 'type' => 'text', 'label' => 'Own Engine Google Account Email', 'description' => 'Dedicated burner Google account email used by your self-hosted engine to fetch directly from Google Play.'],
            ['group' => 'downloader', 'key' => 'own_engine_aas_token', 'value' => '', 'type' => 'password', 'label' => 'Own Engine AAS Token', 'description' => 'One-time AAS token for your burner Google account (stored in your own database — zero third-party API).'],
            ['group' => 'downloader', 'key' => 'own_engine_device_profile', 'value' => 'px_9a', 'type' => 'text', 'label' => 'Own Engine Device Profile', 'description' => 'Device codename for Google Play delivery (e.g. px_9a, walleye) to pull latest arm64 builds.'],
            ['group' => 'downloader', 'key' => 'own_engine_split_mode', 'value' => 'auto_bundle', 'type' => 'select', 'label' => 'Split APK / App Bundle Handling', 'description' => 'Most new Play Store–only apps ship as Split APKs. auto_bundle automatically packs them into one downloadable .apks archive.'],
            ['group' => 'downloader', 'key' => 'own_engine_bridge_url', 'value' => 'http://127.0.0.1:8085', 'type' => 'text', 'label' => 'Local Bridge HTTP URL', 'description' => 'Used only when Own Engine Driver is set to local_bridge.'],
            ['group' => 'downloader', 'key' => 'own_engine_bridge_secret', 'value' => '', 'type' => 'password', 'label' => 'Local Bridge Secret Header', 'description' => 'Optional X-Bridge-Token shared between Laravel and tools/playstore-bridge/server.py.'],
            ['group' => 'downloader', 'key' => 'own_engine_cache_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Cache Downloaded APKs Locally', 'description' => 'Saves APKs in storage/app/apks/ so repeat downloads are instant without hitting Google Play again.'],
            ['group' => 'downloader', 'key' => 'own_engine_fallback_mirrors', 'value' => '1', 'type' => 'boolean', 'label' => 'Allow Automatic Fallback Mirrors', 'description' => 'When Own Engine is unconfigured or unavailable, fall back to built-in direct CDN mirrors (Aptoide / F-Droid).'],
            ['group' => 'downloader', 'key' => 'countdown_seconds', 'value' => '10', 'type' => 'number', 'label' => 'Processing Countdown (Seconds)', 'description' => 'Wait time before revealing post-timer ads and unlocking the direct download link.'],
            ['group' => 'downloader', 'key' => 'recent_searches_limit', 'value' => '8', 'type' => 'number', 'label' => 'Recent Searches Limit', 'description' => 'Number of recent app searches displayed on the homepage.'],
            ['group' => 'downloader', 'key' => 'show_recent_searches', 'value' => '1', 'type' => 'boolean', 'label' => 'Show Recent Searches Section', 'description' => 'Toggle the Recent Searches grid below the search box.'],
            ['group' => 'downloader', 'key' => 'cache_ttl_hours', 'value' => '6', 'type' => 'number', 'label' => 'Metadata Cache TTL (Hours)', 'description' => 'How long fetched app info and APK links stay cached before refreshing.'],
            ['group' => 'downloader', 'key' => 'token_expiry_minutes', 'value' => '30', 'type' => 'number', 'label' => 'Download Token Expiry (Minutes)', 'description' => 'How long generated processing/download links remain valid.'],
            ['group' => 'downloader', 'key' => 'provider_aptoide_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Enable Aptoide Direct CDN Fallback', 'description' => 'Fetches direct .apk CDN download URLs with MD5 checksum and malware status.'],
            ['group' => 'downloader', 'key' => 'provider_fdroid_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Enable F-Droid Repository Fallback', 'description' => 'Fallback direct APK source for open-source Android applications.'],
            ['group' => 'downloader', 'key' => 'provider_playstore_meta', 'value' => '1', 'type' => 'boolean', 'label' => 'Enable Live Google Play Metadata', 'description' => 'Fetches official title, developer, icon, rating, and description directly from Play Store.'],
            ['group' => 'downloader', 'key' => 'custom_api_enabled', 'value' => '0', 'type' => 'boolean', 'label' => 'Enable Custom External APK API', 'description' => 'Connect your own apkeep / Aurora / gplaycli or third-party microservice endpoint.'],
            ['group' => 'downloader', 'key' => 'custom_api_url', 'value' => '', 'type' => 'text', 'label' => 'Custom API Endpoint URL', 'description' => 'Use {package}, {arch}, {android}, {lang} placeholders. Expected JSON: {"download_url":"..."}'],
            ['group' => 'downloader', 'key' => 'custom_api_key', 'value' => '', 'type' => 'password', 'label' => 'Custom API Bearer Token', 'description' => 'Optional Authorization: Bearer header sent to your custom API.'],
            ['group' => 'downloader', 'key' => 'proxy_download_mode', 'value' => 'redirect', 'type' => 'select', 'label' => 'Download Delivery Mode', 'description' => 'redirect sends user straight to CDN (fastest, saves server bandwidth); stream pipes through PHP.'],
            ['group' => 'downloader', 'key' => 'auto_start_download', 'value' => '0', 'type' => 'boolean', 'label' => 'Auto-Start Download at 0s', 'description' => 'If enabled, automatically initiates the APK download once the countdown finishes.'],
            ['group' => 'downloader', 'key' => 'show_device_options', 'value' => '1', 'type' => 'boolean', 'label' => 'Show Device / Arch Options Drawer', 'description' => 'Allows users to pick Phone/Tablet/TV, Architecture, Android Version, and Language.'],

            // SEO
            ['group' => 'seo', 'key' => 'meta_title', 'value' => 'APKFlow - Download APK from Google Play Online (Free)', 'type' => 'text', 'label' => 'Default Meta Title', 'description' => 'Used on the homepage and as fallback.'],
            ['group' => 'seo', 'key' => 'meta_description', 'value' => 'Download original Android APK files directly from Google Play Store links or package names. Fast, safe, free, and no login required.', 'type' => 'textarea', 'label' => 'Default Meta Description', 'description' => 'Ideal length: 140-160 characters.'],
            ['group' => 'seo', 'key' => 'meta_keywords', 'value' => 'apk downloader, google play apk downloader, direct apk download, play store downloader, free android apk', 'type' => 'text', 'label' => 'Meta Keywords', 'description' => 'Comma-separated SEO keywords.'],
            ['group' => 'seo', 'key' => 'og_image_url', 'value' => '/images/og-share.jpg', 'type' => 'text', 'label' => 'OpenGraph Share Image URL', 'description' => 'Used when links are shared on Facebook, WhatsApp, or X.'],
            ['group' => 'seo', 'key' => 'canonical_base_url', 'value' => '', 'type' => 'text', 'label' => 'Canonical Base URL', 'description' => 'Leave empty to automatically use your current APP_URL / domain.'],
            ['group' => 'seo', 'key' => 'google_site_verification', 'value' => '', 'type' => 'text', 'label' => 'Google Search Console Code', 'description' => 'Content value of google-site-verification meta tag.'],
            ['group' => 'seo', 'key' => 'bing_site_verification', 'value' => '', 'type' => 'text', 'label' => 'Bing Webmaster Code', 'description' => 'Content value of msvalidate.01 meta tag.'],
            ['group' => 'seo', 'key' => 'analytics_code', 'value' => '', 'type' => 'code', 'label' => 'Google Analytics / GTM Code', 'description' => 'Optional tracking snippet injected into <head>.'],
            ['group' => 'seo', 'key' => 'app_title_template', 'value' => '{name} APK Download (v{version}) - Free Android | {site}', 'type' => 'text', 'label' => 'App Page Title Template', 'description' => 'Placeholders: {name}, {version}, {package}, {site}'],

            // Sitemap & Robots
            ['group' => 'sitemap', 'key' => 'sitemap_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Enable Dynamic /sitemap.xml', 'description' => 'Serves an auto-updated XML sitemap including homepage, pages, and cached apps.'],
            ['group' => 'sitemap', 'key' => 'sitemap_include_apps', 'value' => '1', 'type' => 'boolean', 'label' => 'Include App Pages in Sitemap', 'description' => 'Helps search engines index every searched app page.'],
            ['group' => 'sitemap', 'key' => 'sitemap_include_pages', 'value' => '1', 'type' => 'boolean', 'label' => 'Include Legal/Info Pages in Sitemap', 'description' => 'Includes Privacy Policy, Terms, DMCA, and custom pages.'],
            ['group' => 'sitemap', 'key' => 'sitemap_changefreq', 'value' => 'daily', 'type' => 'text', 'label' => 'Default Change Frequency', 'description' => 'always, hourly, daily, weekly, monthly.'],
            ['group' => 'sitemap', 'key' => 'sitemap_max_apps', 'value' => '500', 'type' => 'number', 'label' => 'Max Apps in Sitemap', 'description' => 'Limits XML size for fast crawling.'],
            ['group' => 'sitemap', 'key' => 'robots_txt', 'value' => "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /processing/\nDisallow: /download/\n\nSitemap: {site_url}/sitemap.xml", 'type' => 'textarea', 'label' => 'robots.txt Content', 'description' => 'Use {site_url} placeholder for automatic domain URL.'],

            // Global Ads Controls
            ['group' => 'ads_global', 'key' => 'ads_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Master Ads Switch', 'description' => 'Quickly turn all advertisements on or off across the entire website.'],
            ['group' => 'ads_global', 'key' => 'show_ad_placeholders', 'value' => '1', 'type' => 'boolean', 'label' => 'Show Placeholder Label When Empty', 'description' => 'Shows a subtle preview box for empty active slots (turn off in production).'],
            ['group' => 'ads_global', 'key' => 'processing_ad_reveal_mode', 'value' => 'after_countdown', 'type' => 'select', 'label' => 'Processing Page Ad Mode', 'description' => 'after_countdown reveals the main ad right when the 10-second countdown completes.'],

            // Security & Cloudflare Turnstile CAPTCHA
            ['group' => 'security', 'key' => 'turnstile_enabled', 'value' => '0', 'type' => 'boolean', 'label' => 'Enable Cloudflare Turnstile CAPTCHA', 'description' => 'Requires visitors to pass Cloudflare Turnstile right before the Final Download button triggers.'],
            ['group' => 'security', 'key' => 'turnstile_site_key', 'value' => '', 'type' => 'text', 'label' => 'Cloudflare Turnstile Site Key', 'description' => 'Public site key from Cloudflare Dashboard → Turnstile (e.g. 0x4AAAAAAA...).'],
            ['group' => 'security', 'key' => 'turnstile_secret_key', 'value' => '', 'type' => 'password', 'label' => 'Cloudflare Turnstile Secret Key', 'description' => 'Private secret key used for server-side verification against Cloudflare siteverify API.'],
            ['group' => 'security', 'key' => 'turnstile_theme', 'value' => 'light', 'type' => 'select', 'label' => 'Turnstile Widget Theme', 'description' => 'Appearance of the CAPTCHA box shown on the processing page.'],

            // Dedicated Bundle / Split APK Installer Page
            ['group' => 'installer', 'key' => 'installer_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Enable Dedicated /apk-installer Page', 'description' => 'Shows the standalone Bundle Installer page in navigation, footer, and download guides.'],
            ['group' => 'installer', 'key' => 'installer_title', 'value' => 'APKFlow Bundle Installer (.apks / .xapk)', 'type' => 'text', 'label' => 'Installer App Name', 'description' => 'Headline displayed on /apk-installer.'],
            ['group' => 'installer', 'key' => 'installer_subtitle', 'value' => 'Install Split APKs, App Bundles (.apks / .xapk), and standard .apk files cleanly on Android with one tap.', 'type' => 'textarea', 'label' => 'Installer Short Description', 'description' => 'Shown under the title on the dedicated installer page.'],
            ['group' => 'installer', 'key' => 'installer_version', 'value' => '1.0.0', 'type' => 'text', 'label' => 'Version Name', 'description' => 'Displayed version badge (e.g. 1.0.0).'],
            ['group' => 'installer', 'key' => 'installer_size_label', 'value' => '', 'type' => 'text', 'label' => 'File Size Label', 'description' => 'Auto-filled when you upload a file, or enter manually for external links (e.g. 4.8 MB).'],
            ['group' => 'installer', 'key' => 'installer_min_android', 'value' => 'Android 6.0+', 'type' => 'text', 'label' => 'Minimum Android Version', 'description' => 'Compatibility badge on the installer page.'],
            ['group' => 'installer', 'key' => 'installer_sha256', 'value' => '', 'type' => 'text', 'label' => 'SHA-256 Integrity Hash (Optional)', 'description' => 'Auto-computed on file upload, or paste your own checksum.'],
            ['group' => 'installer', 'key' => 'installer_source_mode', 'value' => 'external_url', 'type' => 'select', 'label' => 'Installer File Source', 'description' => 'Choose whether to serve the uploaded .apk file or redirect to your custom external download URL.'],
            ['group' => 'installer', 'key' => 'installer_file_url', 'value' => '', 'type' => 'text', 'label' => 'External Installer APK URL', 'description' => 'Paste your own direct download link (GitHub Release, CDN, R2, etc.).'],
            ['group' => 'installer', 'key' => 'installer_uploaded_path', 'value' => '', 'type' => 'text', 'label' => 'Uploaded Installer Path (Internal)', 'description' => 'Managed automatically when uploading an APK in Admin → APK Installer Page.'],
            ['group' => 'installer', 'key' => 'installer_features', 'value' => "One-tap Split APK (.apks) & .xapk installation\nClean Material UI with zero bloat\nSupports standard .apk and OBB data placement\nWorks offline without Google account login\nLightweight and battery friendly\nSafe signature verification before install", 'type' => 'textarea', 'label' => 'Key Features (one per line)', 'description' => 'Rendered as a crisp feature checklist on /apk-installer.'],
            ['group' => 'installer', 'key' => 'installer_changelog', 'value' => "Initial release with full Split APK (.apks) and .xapk bundle installation support.", 'type' => 'textarea', 'label' => 'Release Notes / Changelog', 'description' => 'Shown on the dedicated installer page.'],
            ['group' => 'installer', 'key' => 'installer_download_count', 'value' => '0', 'type' => 'number', 'label' => 'Installer Download Counter', 'description' => 'Automatically incremented each time a visitor downloads your installer.'],

            // Maintenance & Social
            ['group' => 'maintenance', 'key' => 'maintenance_mode', 'value' => '0', 'type' => 'boolean', 'label' => 'Maintenance Mode', 'description' => 'Shows a maintenance notice to public visitors while admins can still access the site.'],
            ['group' => 'maintenance', 'key' => 'maintenance_message', 'value' => 'We are performing quick maintenance to improve download speeds. Please check back in a few minutes.', 'type' => 'textarea', 'label' => 'Maintenance Message', 'description' => 'Displayed when maintenance mode is active.'],
        ];

        foreach ($settings as $item) {
            Setting::updateOrCreate(['key' => $item['key']], $item);
        }
        Setting::flushCache();

        // 3. Ad Slots
        $adSlots = [
            [
                'slot_key' => 'header_head',
                'name' => 'Global <head> Script',
                'placement_description' => 'Injected inside <head> (AdSense Auto Ads, verification scripts, push SDK).',
                'code' => '',
                'is_active' => false,
                'display_delay_seconds' => 0,
                'device_target' => 'all',
                'sort_order' => 1,
            ],
            [
                'slot_key' => 'home_top_banner',
                'name' => 'Homepage Top Banner',
                'placement_description' => 'Displayed just below the navbar on the homepage (728x90 / responsive).',
                'code' => '<div class="ad-demo-box"><span class="ad-badge">AD</span><strong>Top Banner Slot (728×90 Responsive)</strong><small>Edit or replace in Admin Panel → Ads Manager</small></div>',
                'is_active' => true,
                'display_delay_seconds' => 0,
                'device_target' => 'all',
                'sort_order' => 2,
            ],
            [
                'slot_key' => 'home_below_search',
                'name' => 'Below Search Box Banner',
                'placement_description' => 'Displayed right between the search form and Recent Searches grid.',
                'code' => '',
                'is_active' => false,
                'display_delay_seconds' => 0,
                'device_target' => 'all',
                'sort_order' => 3,
            ],
            [
                'slot_key' => 'home_mid_banner',
                'name' => 'Homepage Mid-Page Banner',
                'placement_description' => 'Displayed between Recent Searches and How It Works.',
                'code' => '',
                'is_active' => false,
                'display_delay_seconds' => 0,
                'device_target' => 'all',
                'sort_order' => 4,
            ],
            [
                'slot_key' => 'app_detail_inline',
                'name' => 'App Details Page Ad',
                'placement_description' => 'Shown inside the App Preview page above Technical Details.',
                'code' => '<div class="ad-demo-box"><span class="ad-badge">AD</span><strong>App Details Inline Banner</strong><small>Replace with AdSense / Adsterra code in Admin Panel → Ads Manager</small></div>',
                'is_active' => true,
                'display_delay_seconds' => 0,
                'device_target' => 'all',
                'sort_order' => 5,
            ],
            [
                'slot_key' => 'processing_during_timer',
                'name' => 'Processing Page (During Countdown)',
                'placement_description' => 'Optional smaller ad shown while the 10-second timer is running.',
                'code' => '',
                'is_active' => false,
                'display_delay_seconds' => 0,
                'device_target' => 'all',
                'sort_order' => 6,
            ],
            [
                'slot_key' => 'processing_after_timer',
                'name' => 'Processing Page Ad (After 10s Countdown)',
                'placement_description' => 'Main sponsored ad unit revealed automatically when the 10-second timer hits 0!',
                'code' => '<div class="ad-demo-box ad-demo-highlight"><span class="ad-badge">SPONSORED AD</span><strong>Post-Countdown High-Visibility Ad Slot</strong><small>This slot automatically unlocks after the 10-second countdown finishes. Paste your AdSense, Adsterra, or custom HTML banner in Admin Panel → Ads Manager.</small></div>',
                'is_active' => true,
                'display_delay_seconds' => 10,
                'device_target' => 'all',
                'sort_order' => 7,
            ],
            [
                'slot_key' => 'footer_sticky',
                'name' => 'Footer Sticky Banner',
                'placement_description' => 'Optional sticky anchor banner near the bottom edge of the screen.',
                'code' => '',
                'is_active' => false,
                'display_delay_seconds' => 0,
                'device_target' => 'all',
                'sort_order' => 8,
            ],
        ];

        foreach ($adSlots as $slot) {
            AdSlot::updateOrCreate(['slot_key' => $slot['slot_key']], $slot);
        }
        AdSlot::flushCache();

        // 4. Pre-seeded Popular Apps (so Recent Searches looks crisp immediately!)
        $apps = [
            [
                'package_name' => 'com.whatsapp',
                'name' => 'WhatsApp Messenger',
                'developer' => 'WhatsApp Inc.',
                'category' => 'Communication',
                'icon_url' => 'https://pool.img.aptoide.com/gamesandapps0/27d8f9ef7935216a2c8fddfa54a32901_icon.png',
                'version_name' => '2.26.49.1',
                'version_code' => '264900110',
                'file_size_bytes' => 119372545,
                'file_size_human' => '113.8 MB',
                'rating' => 4.25,
                'downloads_text' => '2B+',
                'content_rating' => 'Everyone',
                'summary' => 'Simple. Reliable. Private messaging and calling for free, available all over the world.',
                'malware_status' => 'TRUSTED',
                'download_provider' => 'Aptoide Direct CDN',
                'is_featured' => true,
                'search_count' => 184,
                'download_count' => 112,
                'last_searched_at' => now()->subMinutes(4),
            ],
            [
                'package_name' => 'com.zhiliaoapp.musically',
                'name' => 'TikTok',
                'developer' => 'TikTok Pte. Ltd.',
                'category' => 'Social',
                'icon_url' => '',
                'version_name' => '47.9.3',
                'version_code' => '2024709030',
                'file_size_human' => '148.2 MB',
                'rating' => 4.40,
                'downloads_text' => '1B+',
                'content_rating' => 'Teen',
                'summary' => 'Videos, music, and live streams tailored to what you love to watch.',
                'malware_status' => 'TRUSTED',
                'download_provider' => 'Aptoide Direct CDN',
                'is_featured' => true,
                'search_count' => 142,
                'download_count' => 91,
                'last_searched_at' => now()->subMinutes(12),
            ],
            [
                'package_name' => 'com.instagram.android',
                'name' => 'Instagram',
                'developer' => 'Instagram',
                'category' => 'Social',
                'icon_url' => '',
                'version_name' => '435.0.0.37.76',
                'file_size_human' => '94.6 MB',
                'rating' => 4.20,
                'downloads_text' => '5B+',
                'content_rating' => 'Teen',
                'summary' => 'Create & share photos, stories, and reels with friends you love.',
                'malware_status' => 'TRUSTED',
                'download_provider' => 'Aptoide Direct CDN',
                'is_featured' => true,
                'search_count' => 126,
                'download_count' => 74,
                'last_searched_at' => now()->subMinutes(21),
            ],
            [
                'package_name' => 'com.android.chrome',
                'name' => 'Google Chrome',
                'developer' => 'Google LLC',
                'category' => 'Tools',
                'icon_url' => '',
                'version_name' => '158.0.8127.42',
                'file_size_human' => '132.0 MB',
                'rating' => 4.50,
                'downloads_text' => '10B+',
                'content_rating' => 'Everyone',
                'summary' => 'Fast, simple, and secure web browser built for Android devices.',
                'malware_status' => 'TRUSTED',
                'download_provider' => 'Aptoide Direct CDN',
                'is_featured' => true,
                'search_count' => 98,
                'download_count' => 63,
                'last_searched_at' => now()->subMinutes(34),
            ],
            [
                'package_name' => 'org.telegram.messenger',
                'name' => 'Telegram',
                'developer' => 'Telegram FZ-LLC',
                'category' => 'Communication',
                'icon_url' => '',
                'version_name' => 'Latest Official',
                'file_size_human' => '72.0 MB',
                'rating' => 4.55,
                'downloads_text' => '1B+',
                'content_rating' => 'Mature 17+',
                'summary' => 'Fast, secure, and synced cloud messaging across all your devices.',
                'malware_status' => 'TRUSTED',
                'download_provider' => 'Admin Verified Direct Link',
                'manual_override_url' => 'https://telegram.org/dl/android/apk',
                'download_url' => 'https://telegram.org/dl/android/apk',
                'is_featured' => true,
                'search_count' => 89,
                'download_count' => 58,
                'last_searched_at' => now()->subMinutes(47),
            ],
            [
                'package_name' => 'org.videolan.vlc',
                'name' => 'VLC for Android',
                'developer' => 'Videolabs',
                'category' => 'Video Players',
                'icon_url' => '',
                'version_name' => '3.7.2',
                'file_size_human' => '41.5 MB',
                'rating' => 4.35,
                'downloads_text' => '100M+',
                'content_rating' => 'Everyone',
                'summary' => 'Open-source multimedia player supporting virtually every video and audio format.',
                'malware_status' => 'TRUSTED',
                'download_provider' => 'F-Droid Open Repository',
                'is_featured' => false,
                'search_count' => 54,
                'download_count' => 31,
                'last_searched_at' => now()->subHours(2),
            ],
        ];

        foreach ($apps as $app) {
            AppRecord::updateOrCreate(['package_name' => $app['package_name']], $app);
        }

        // 5. FAQs
        $faqs = [
            ['question' => 'Is this APK Downloader free and safe?', 'answer' => 'Yes. Our platform looks up official Google Play metadata and resolves verified direct APK downloads from trusted CDN repositories and open-source mirrors. No Google login or paid subscription is required.', 'sort_order' => 1],
            ['question' => 'Can I paste a Play Store URL or just a package name?', 'answer' => 'Both work automatically! You can paste a full link like https://play.google.com/store/apps/details?id=com.whatsapp or simply type com.whatsapp.', 'sort_order' => 2],
            ['question' => 'Why is there a 10-second processing page?', 'answer' => 'During the brief countdown, our server validates the download token, checks package availability across configured mirrors, and prepares a clean direct APK link.', 'sort_order' => 3],
            ['question' => 'Can I download paid apps for free?', 'answer' => 'No. We strictly support free Android applications only and do not host or distribute paid/cracked apps.', 'sort_order' => 4],
            ['question' => 'What if an app cannot be found on default mirrors?', 'answer' => 'Site administrators can add a verified direct APK override link for any package directly from the Admin Panel, or connect a custom external Play Store API endpoint.', 'sort_order' => 5],
        ];

        foreach ($faqs as $faq) {
            Faq::updateOrCreate(['question' => $faq['question']], $faq + ['is_active' => true]);
        }

        // 6. Legal / CMS Pages
        $pages = [
            [
                'title' => 'Privacy Policy',
                'slug' => 'privacy-policy',
                'meta_title' => 'Privacy Policy - APKFlow',
                'meta_description' => 'Read how we handle search requests, cookies, and advertising on APKFlow.',
                'content' => "<h2>Information We Collect</h2><p>We log anonymized package lookups and basic download counts to power the Recent Searches section and keep download mirrors reliable. We do not ask for or store your Google account password.</p><h2>Advertising & Cookies</h2><p>Third-party advertising partners may use cookies to serve relevant ads after the processing countdown. You can manage cookie preferences in your browser settings.</p><h2>Contact</h2><p>If you have privacy questions, please reach out through our support email listed in site settings.</p>",
                'sort_order' => 1,
            ],
            [
                'title' => 'Terms of Service',
                'slug' => 'terms-of-service',
                'meta_title' => 'Terms of Service - APKFlow',
                'meta_description' => 'Usage guidelines and terms for APKFlow APK Downloader.',
                'content' => "<h2>Acceptable Use</h2><p>APKFlow is provided strictly for downloading free, publicly available Android applications for personal use, testing, or backup purposes.</p><h2>No Affiliation</h2><p>APKFlow is independent and not affiliated with Google LLC. All trademarks, logos, and app copyrights belong to their respective developers.</p><h2>Availability</h2><p>Download availability depends on third-party mirrors and upstream repositories.</p>",
                'sort_order' => 2,
            ],
            [
                'title' => 'DMCA & Takedown',
                'slug' => 'dmca',
                'meta_title' => 'DMCA Policy - APKFlow',
                'meta_description' => 'How copyright owners can submit takedown requests.',
                'content' => "<h2>Copyright Notice</h2><p>We respect intellectual property rights. If you are a developer or authorized representative and wish to have a package link removed or hidden from our index, please send us the exact package name and proof of ownership.</p><h2>Fast Removal</h2><p>Administrators can immediately hide or disable any package listing from the Admin Panel upon verification.</p>",
                'sort_order' => 3,
            ],
            [
                'title' => 'How to Install APK',
                'slug' => 'install-apk-guide',
                'meta_title' => 'How to Install APK Files on Android',
                'meta_description' => 'Step-by-step guide to safely installing downloaded APK files on Android.',
                'content' => "<h2>Step 1: Download the APK</h2><p>Paste the Google Play URL or package name on our homepage, wait for the countdown on the processing page, and tap the direct download button.</p><h2>Step 2: Allow Unknown Sources</h2><p>Open the downloaded file from your browser Downloads list. If prompted, enable \"Install unknown apps\" for your browser in Android Settings.</p><h2>Step 3: Install &amp; Open</h2><p>Tap Install and wait a few seconds. If the app downloaded as a <strong>.apks split bundle</strong>, open it with SAI (Split APKs Installer) or APKMirror Installer.</p>",
                'sort_order' => 4,
            ],
            [
                'title' => 'About Us',
                'slug' => 'about-us',
                'meta_title' => 'About Us - APKFlow',
                'meta_description' => 'Learn more about APKFlow and how we deliver safe, direct Android APK downloads.',
                'content' => "<h2>Our Mission</h2><p>APKFlow makes accessing free, original Android applications fast and straightforward for users across phones, tablets, Android TVs, and regions with limited store access.</p><h2>Why Choose APKFlow?</h2><p>We display live Google Play metadata, crisp official screenshots, checksums, and clear safety badges — with zero required account logins and full transparency.</p>",
                'sort_order' => 5,
            ],
            [
                'title' => 'Contact Us',
                'slug' => 'contact',
                'meta_title' => 'Contact Us - APKFlow',
                'meta_description' => 'Get in touch for support, broken links, or partnership inquiries.',
                'content' => "<h2>Support &amp; Inquiries</h2><p>Have a question, found a broken download link, or need to submit a developer takedown notice? You can use the <strong>Report</strong> button on any app page or reach our team directly by email.</p><h2>Response Time</h2><p>We review incoming reports inside our admin inbox and typically respond within 24–48 business hours.</p>",
                'sort_order' => 6,
            ],
        ];

        foreach ($pages as $page) {
            Page::updateOrCreate(['slug' => $page['slug']], $page + ['show_in_footer' => true, 'is_active' => true]);
        }
    }
}
