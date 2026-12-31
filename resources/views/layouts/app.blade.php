<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', ($siteSettings['site_name'] ?? 'APK Downloader') . ' — ' . ($siteSettings['site_tagline'] ?? 'Direct Google Play APK Downloader'))</title>
    <meta name="description" content="@yield('meta_description', $siteSettings['meta_description'] ?? 'Download original APK files directly from Google Play Store. Free, fast, safe, and no login required.')">
    @if(!empty($siteSettings['meta_keywords']))
        <meta name="keywords" content="{{ $siteSettings['meta_keywords'] }}">
    @endif
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', $siteSettings['site_name'] ?? 'APK Downloader')">
    <meta property="og:description" content="@yield('meta_description', $siteSettings['meta_description'] ?? 'Download original APK files directly from Google Play Store.')">
    <meta property="og:image" content="@yield('og_image', asset('images/og-share.jpg'))">
    <meta name="theme-color" content="#07070f">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script>
        (function () {
            var saved = localStorage.getItem('apkflow_theme');
            document.documentElement.setAttribute('data-theme', saved || 'dark');
        })();
    </script>
    @stack('head')
</head>
<body>
    <header class="header" id="header">
        <div class="container">
            <nav class="nav" aria-label="Main navigation">
                <a href="{{ route('home') }}" class="nav__logo" aria-label="{{ $siteSettings['site_name'] ?? 'APK Downloader' }} Home">
                    <svg viewBox="0 0 32 32" width="28" height="28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M21.477 4.634a.5.5 0 00-.854.508l1.88 3.162A10.47 10.47 0 0016 6.5a10.47 10.47 0 00-6.503 1.804l1.88-3.162a.5.5 0 10-.854-.508L8.42 8.322A10.5 10.5 0 005.5 16h21a10.5 10.5 0 00-2.92-7.678l2.103-3.688zM11 13a1 1 0 110-2 1 1 0 010 2zm10 0a1 1 0 110-2 1 1 0 010 2z" fill="currentColor"/>
                        <path d="M5.5 17v4a10.5 10.5 0 0021 0v-4h-21z" fill="currentColor" opacity="0.5"/>
                    </svg>
                    <span>{{ $siteSettings['site_name'] ?? 'APK Downloader' }}</span>
                </a>

                <div class="nav__links" id="navLinks">
                    <a href="{{ route('home') }}#recent-apps" class="nav__link">Recent Apps</a>
                    <a href="{{ route('home') }}#how-it-works" class="nav__link">How It Works</a>
                    <a href="{{ route('home') }}#features" class="nav__link">Features</a>
                    <a href="{{ route('installer.show') }}" class="nav__link {{ request()->routeIs('installer.*') ? 'is-active' : '' }}">APK Installer</a>
                    <a href="{{ route('home') }}#faq" class="nav__link">FAQ</a>
                </div>

                <div class="nav__actions">
                    <button type="button" class="theme-toggle" id="theme-toggle" aria-label="Toggle dark/light theme" title="Toggle theme">
                        <svg id="theme-icon-sun" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                        <svg id="theme-icon-moon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
                    </button>

                    @auth
                        @if(auth()->user()->is_admin)
                            <a href="{{ route('admin.dashboard') }}" class="nav__admin-btn">Admin Panel</a>
                        @endif
                    @else
                        <a href="{{ route('admin.login') }}" class="nav__admin-btn">Admin</a>
                    @endauth

                    <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open menu">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                </div>
            </nav>
        </div>
    </header>

    <div class="mobile-drawer" id="mobileDrawer">
        <a href="{{ route('home') }}#recent-apps">Recent Apps</a>
        <a href="{{ route('home') }}#how-it-works">How It Works</a>
        <a href="{{ route('home') }}#features">Features</a>
        <a href="{{ route('installer.show') }}">Bundle APK Installer</a>
        <a href="{{ route('home') }}#faq">FAQ</a>
        @auth
            @if(auth()->user()->is_admin)
                <a href="{{ route('admin.dashboard') }}">Admin Panel</a>
            @endif
        @else
            <a href="{{ route('admin.login') }}">Admin Login</a>
        @endauth
    </div>

    @if(!empty($activeAdSlots['header_banner']))
        <div class="container">
            <div class="ad-slot">
                <div class="ad-slot__label">Sponsored</div>
                {!! $activeAdSlots['header_banner']->html_code !!}
            </div>
        </div>
    @endif

    <main>
        @if(session('success'))
            <div class="container" style="margin-top:16px;">
                <div class="alert alert-success">{{ session('success') }}</div>
            </div>
        @endif
        @if(session('error'))
            <div class="container" style="margin-top:16px;">
                <div class="alert alert-danger">{{ session('error') }}</div>
            </div>
        @endif
        @if($errors->any())
            <div class="container" style="margin-top:16px;">
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            </div>
        @endif

        @yield('content')
    </main>

    @if(!empty($activeAdSlots['footer_banner']))
        <div class="container">
            <div class="ad-slot">
                <div class="ad-slot__label">Sponsored</div>
                {!! $activeAdSlots['footer_banner']->html_code !!}
            </div>
        </div>
    @endif

    <footer class="footer" id="footer">
        <div class="container">
            <div class="footer__grid">
                <div class="footer__brand">
                    <a href="{{ route('home') }}" class="footer__logo" aria-label="{{ $siteSettings['site_name'] ?? 'APK Downloader' }} Home">
                        <svg viewBox="0 0 32 32" width="24" height="24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M21.477 4.634a.5.5 0 00-.854.508l1.88 3.162A10.47 10.47 0 0016 6.5a10.47 10.47 0 00-6.503 1.804l1.88-3.162a.5.5 0 10-.854-.508L8.42 8.322A10.5 10.5 0 005.5 16h21a10.5 10.5 0 00-2.92-7.678l2.103-3.688zM11 13a1 1 0 110-2 1 1 0 010 2zm10 0a1 1 0 110-2 1 1 0 010 2z" fill="currentColor"/>
                            <path d="M5.5 17v4a10.5 10.5 0 0021 0v-4h-21z" fill="currentColor" opacity="0.5"/>
                        </svg>
                        <span>{{ $siteSettings['site_name'] ?? 'APK Downloader' }}</span>
                    </a>
                    <p class="footer__desc">{{ $siteSettings['footer_about'] ?? 'A platform that enables users to directly and safely download original APK files from Google Play.' }}</p>
                </div>

                <div class="footer__col">
                    <h4>Tools</h4>
                    <ul>
                        <li><a href="{{ route('home') }}">APK Downloader</a></li>
                        <li><a href="{{ route('installer.show') }}">Bundle APK Installer</a></li>
                        <li><a href="{{ route('home') }}#how-it-works">Install APK Guide</a></li>
                        <li><a href="{{ route('sitemap') }}">XML Sitemap</a></li>
                    </ul>
                </div>

                <div class="footer__col">
                    <h4>Legal</h4>
                    <ul>
                        @forelse($footerPages as $fp)
                            <li><a href="{{ route('page.show', $fp->slug) }}">{{ $fp->title }}</a></li>
                        @empty
                            <li><a href="{{ route('page.show', 'privacy-policy') }}">Privacy Policy</a></li>
                            <li><a href="{{ route('page.show', 'terms-of-service') }}">Terms of Service</a></li>
                            <li><a href="{{ route('page.show', 'dmca') }}">DMCA</a></li>
                        @endforelse
                    </ul>
                </div>

                <div class="footer__col">
                    <h4>Resources</h4>
                    <ul>
                        <li><a href="{{ route('home') }}#recent-apps">Recent Searches</a></li>
                        <li><a href="{{ route('home') }}#features">Key Features</a></li>
                        <li><a href="{{ route('home') }}#faq">FAQ</a></li>
                        <li><a href="{{ route('admin.dashboard') }}">Admin Center</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer__bottom">
                <p>{{ $siteSettings['footer_copyright'] ?? '© ' . date('Y') . ' ' . ($siteSettings['site_name'] ?? 'APK Downloader') . '. All rights reserved.' }}</p>
                <p class="footer__disclaimer">Google Play and the Google Play logo are trademarks of Google LLC. This site is not affiliated with, endorsed by, or sponsored by Google LLC. We provide original APK files for free Android apps.</p>
            </div>
        </div>
    </footer>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    <script>
        (function () {
            var toggle = document.getElementById('theme-toggle');
            var sun = document.getElementById('theme-icon-sun');
            var moon = document.getElementById('theme-icon-moon');

            function syncIcons(theme) {
                if (!sun || !moon) return;
                if (theme === 'dark') {
                    sun.style.display = 'block';
                    moon.style.display = 'none';
                } else {
                    sun.style.display = 'none';
                    moon.style.display = 'block';
                }
            }

            syncIcons(document.documentElement.getAttribute('data-theme') || 'dark');

            if (toggle) {
                toggle.addEventListener('click', function () {
                    var current = document.documentElement.getAttribute('data-theme') || 'dark';
                    var next = current === 'dark' ? 'light' : 'dark';
                    document.documentElement.setAttribute('data-theme', next);
                    localStorage.setItem('apkflow_theme', next);
                    syncIcons(next);
                });
            }

            var mobileBtn = document.getElementById('mobileMenuBtn');
            var mobileDrawer = document.getElementById('mobileDrawer');
            if (mobileBtn && mobileDrawer) {
                mobileBtn.addEventListener('click', function () {
                    mobileDrawer.classList.toggle('is-open');
                });
                mobileDrawer.querySelectorAll('a').forEach(function (a) {
                    a.addEventListener('click', function () {
                        mobileDrawer.classList.remove('is-open');
                    });
                });
            }

            window.showToast = function (msg) {
                var toast = document.getElementById('toast');
                if (!toast) return;
                toast.textContent = msg;
                toast.classList.add('is-open');
                clearTimeout(window.__toastTimer);
                window.__toastTimer = setTimeout(function () {
                    toast.classList.remove('is-open');
                }, 3200);
            };
        })();
    </script>
    @stack('scripts')
</body>
</html>
