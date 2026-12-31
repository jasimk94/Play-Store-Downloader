@php
    $siteName = $siteSettings['site_name'] ?? 'APKFlow';
    $accent = $siteSettings['primary_color'] ?? '#059669';
    $canonicalBase = rtrim($siteSettings['canonical_base_url'] ?: url('/'), '/');
    $metaTitle = trim($__env->yieldContent('title')) ?: ($siteSettings['meta_title'] ?? "$siteName - Play Store APK Downloader");
    $metaDesc = trim($__env->yieldContent('meta_description')) ?: ($siteSettings['meta_description'] ?? 'Download free Android APK files from Google Play Store links or package names.');
    $metaKeywords = $siteSettings['meta_keywords'] ?? '';
    $ogImage = trim($__env->yieldContent('og_image')) ?: ($siteSettings['og_image_url'] ?: asset('images/og-share.jpg'));
    $logoUrl = $siteSettings['logo_url'] ?? '';
    $faviconUrl = ($siteSettings['favicon_url'] ?? '') ?: asset('images/favicon.svg');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDesc }}">
    @if($metaKeywords)<meta name="keywords" content="{{ $metaKeywords }}">@endif
    <link rel="canonical" href="{{ $canonicalBase . request()->getRequestUri() }}">

    @if(!empty($siteSettings['google_site_verification']))
        <meta name="google-site-verification" content="{{ $siteSettings['google_site_verification'] }}">
    @endif
    @if(!empty($siteSettings['bing_site_verification']))
        <meta name="msvalidate.01" content="{{ $siteSettings['bing_site_verification'] }}">
    @endif

    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDesc }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif

    @if($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        :root { --primary: {{ $accent }}; }
    </style>

    @if(!empty($siteSettings['analytics_code']))
        {!! $siteSettings['analytics_code'] !!}
    @endif

    @if(($siteSettings['ads_enabled'] ?? '1') === '1' && !empty($activeAdSlots['header_head']['code']))
        {!! $activeAdSlots['header_head']['code'] !!}
    @endif
    @if(($siteSettings['enable_dark_mode_toggle'] ?? '1') === '1')
        <script>
            (function(){try{var t=localStorage.getItem('apkflow_theme');if(t==='dark'){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();
        </script>
    @endif
    @stack('head')
</head>
<body class="@yield('body_class')">
    @if(($siteSettings['announcement_enabled'] ?? '0') === '1' && !empty($siteSettings['announcement_text']))
        <div class="announcement-bar">
            @if(!empty($siteSettings['announcement_url']))
                <a href="{{ $siteSettings['announcement_url'] }}" target="_blank" rel="noopener">{{ $siteSettings['announcement_text'] }}</a>
            @else
                {{ $siteSettings['announcement_text'] }}
            @endif
        </div>
    @endif

    <header class="site-header">
        <div class="container nav-inner">
            <a href="{{ route('home') }}" class="brand">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $siteName }}" class="brand-logo-img">
                @else
                    <span class="brand-mark">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M4 20.5v-17c0-.83.67-1.5 1.5-1.5.31 0 .61.1.86.28l13.79 8.5c.72.44.72 1.49 0 1.94l-13.79 8.5A1.5 1.5 0 0 1 4 20.5z"/></svg>
                    </span>
                @endif
                <span>{{ $siteName }}</span>
            </a>

            <nav class="nav-links" aria-label="Primary">
                <a href="{{ route('home') }}#recent-searches">Explore Apps</a>
                @if(($siteSettings['installer_enabled'] ?? '1') === '1')
                    <a href="{{ route('installer.show') }}">APK Installer</a>
                @endif
                <a href="{{ route('home') }}#how-it-works">How It Works</a>
                <a href="{{ route('home') }}#faq">FAQ</a>
                @if(($siteSettings['enable_dark_mode_toggle'] ?? '1') === '1')
                    <button type="button" class="theme-toggle-btn" id="theme-toggle-desktop" aria-label="Toggle dark mode" title="Toggle Dark / Light Mode">
                        <svg class="icon-moon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    </button>
                @endif
                <a href="{{ route('admin.dashboard') }}" class="nav-admin-btn">Admin Panel</a>
            </nav>

            <div style="display:flex;align-items:center;gap:8px;">
                @if(($siteSettings['enable_dark_mode_toggle'] ?? '1') === '1')
                    <button type="button" class="theme-toggle-btn mobile-theme-only" id="theme-toggle-mobile" aria-label="Toggle dark mode" style="display:none;">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    </button>
                @endif
                <button type="button" class="mobile-menu-btn" id="mobile-menu-btn" aria-label="Toggle navigation" aria-expanded="false">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
            </div>
        </div>

        <nav class="mobile-nav-drawer" id="mobile-nav-drawer" aria-label="Mobile">
            <a href="{{ route('home') }}#recent-searches">Explore Apps</a>
            @if(($siteSettings['installer_enabled'] ?? '1') === '1')
                <a href="{{ route('installer.show') }}">Bundle APK Installer</a>
            @endif
            <a href="{{ route('home') }}#how-it-works">How It Works</a>
            <a href="{{ route('home') }}#faq">FAQ</a>
            <a href="{{ route('sitemap') }}">XML Sitemap</a>
            <a href="{{ route('admin.dashboard') }}" style="color: var(--primary);">Admin Panel →</a>
        </nav>
    </header>

    <main>
        <div class="container" style="padding-top: 12px;">
            @include('components.ad-slot', ['key' => 'home_top_banner'])

            @if(session('error'))
                <div class="alert alert-error"><span>{{ session('error') }}</span></div>
            @endif
            @if(session('success'))
                <div class="alert alert-success"><span>{{ session('success') }}</span></div>
            @endif
            @if(session('info'))
                <div class="alert alert-info"><span>{{ session('info') }}</span></div>
            @endif
        </div>

        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid-4">
                <div>
                    <a href="{{ route('home') }}" class="brand" style="margin-bottom: 10px;">
                        <span class="brand-mark">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M4 20.5v-17c0-.83.67-1.5 1.5-1.5.31 0 .61.1.86.28l13.79 8.5c.72.44.72 1.49 0 1.94l-13.79 8.5A1.5 1.5 0 0 1 4 20.5z"/></svg>
                        </span>
                        <span>{{ $siteName }}</span>
                    </a>
                    <p style="font-size: 0.87rem; color: var(--text-muted); max-width: 340px; margin: 8px 0 0; line-height: 1.65;">
                        {{ $siteSettings['footer_text'] ?? 'Fast, safe Play Store APK downloader with direct links.' }}
                    </p>
                    @php
                        $socials = array_filter([
                            'Telegram' => $siteSettings['social_telegram'] ?? '',
                            'Facebook' => $siteSettings['social_facebook'] ?? '',
                            'YouTube' => $siteSettings['social_youtube'] ?? '',
                            'X / Twitter' => $siteSettings['social_twitter'] ?? '',
                        ]);
                    @endphp
                    @if(count($socials))
                        <div class="social-row">
                            @foreach($socials as $label => $sUrl)
                                <a href="{{ $sUrl }}" target="_blank" rel="noopener" class="social-pill">{{ $label }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div>
                    <div class="footer-col-title">Platform</div>
                    <ul class="footer-links">
                        <li><a href="{{ route('home') }}">APK Downloader</a></li>
                        @if(($siteSettings['installer_enabled'] ?? '1') === '1')
                            <li><a href="{{ route('installer.show') }}">Bundle APK Installer</a></li>
                        @endif
                        <li><a href="{{ route('home') }}#recent-searches">Explore Apps</a></li>
                        <li><a href="{{ route('home') }}#faq">FAQ</a></li>
                    </ul>
                </div>

                <div>
                    <div class="footer-col-title">Pages &amp; Legal</div>
                    <ul class="footer-links">
                        @foreach($footerPages as $fp)
                            <li><a href="{{ route('page.show', $fp->slug) }}">{{ $fp->title }}</a></li>
                        @endforeach
                    </ul>
                </div>

                <div>
                    <div class="footer-col-title">Tools &amp; Support</div>
                    <ul class="footer-links">
                        <li><a href="{{ route('sitemap') }}">XML Sitemap</a></li>
                        <li><a href="{{ route('robots') }}">robots.txt</a></li>
                        <li><a href="{{ route('admin.dashboard') }}">Admin Panel</a></li>
                        @if(!empty($siteSettings['contact_email']))
                            <li><a href="mailto:{{ $siteSettings['contact_email'] }}">{{ $siteSettings['contact_email'] }}</a></li>
                        @endif
                    </ul>
                    <div style="margin-top: 12px;">
                        <span class="badge">● All Systems Online</span>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;align-items:center;">
                    <span>{{ $siteSettings['copyright_text'] ?? '© ' . date('Y') . ' ' . $siteName . '. All rights reserved.' }}</span>
                    <span style="display:flex;gap:14px;flex-wrap:wrap;">
                        <a href="{{ route('page.show', 'privacy-policy') }}">Privacy</a>
                        <a href="{{ route('page.show', 'terms-of-service') }}">Terms</a>
                        <a href="{{ route('page.show', 'dmca') }}">DMCA</a>
                    </span>
                </div>
                <div style="opacity:0.86;">{{ $siteSettings['footer_disclaimer'] ?? '' }}</div>
            </div>
        </div>
    </footer>

    @if(($siteSettings['ads_enabled'] ?? '1') === '1' && !empty($activeAdSlots['footer_sticky']['code']))
        <div class="ad-sticky-footer">
            <div class="container">{!! $activeAdSlots['footer_sticky']['code'] !!}</div>
        </div>
    @endif

    <div id="global-toast" class="toast-pop hidden" role="status" aria-live="polite"></div>

    <style>
        @media (max-width: 768px) { .mobile-theme-only { display: inline-flex !important; } }
    </style>
    <script>
        window.showToast = function (msg) {
            const t = document.getElementById('global-toast');
            if (!t) return;
            t.textContent = msg;
            t.classList.remove('hidden');
            clearTimeout(window._toastTimer);
            window._toastTimer = setTimeout(() => t.classList.add('hidden'), 2400);
        };
        (function () {
            const btn = document.getElementById('mobile-menu-btn');
            const drawer = document.getElementById('mobile-nav-drawer');
            if (btn && drawer) {
                btn.addEventListener('click', () => {
                    const open = drawer.classList.toggle('open');
                    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
                drawer.querySelectorAll('a').forEach(a => a.addEventListener('click', () => drawer.classList.remove('open')));
            }
            function toggleTheme() {
                const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                if (isDark) {
                    document.documentElement.removeAttribute('data-theme');
                    try { localStorage.setItem('apkflow_theme', 'light'); } catch (e) {}
                } else {
                    document.documentElement.setAttribute('data-theme', 'dark');
                    try { localStorage.setItem('apkflow_theme', 'dark'); } catch (e) {}
                }
            }
            document.getElementById('theme-toggle-desktop')?.addEventListener('click', toggleTheme);
            document.getElementById('theme-toggle-mobile')?.addEventListener('click', toggleTheme);
        })();
    </script>
    @stack('scripts')
</body>
</html>
