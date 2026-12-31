<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') - {{ $siteSettings['site_name'] ?? 'APKFlow' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        :root { --primary: {{ $siteSettings['primary_color'] ?? '#059669' }}; }
    </style>
</head>
<body class="admin-body">
    <div class="admin-mobile-bar">
        <button type="button" id="admin-menu-toggle" class="admin-hamburger" aria-label="Open menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <span style="font-weight:800;font-size:0.98rem;">{{ $siteSettings['site_name'] ?? 'APKFlow' }} Admin</span>
        <a href="{{ route('home') }}" target="_blank" style="color:#a7f3d0;font-size:0.8rem;font-weight:700;">Live ↗</a>
    </div>

    <div class="admin-backdrop" id="admin-backdrop"></div>

    <div class="admin-shell">
        <aside class="admin-sidebar" id="admin-sidebar">
            <div class="admin-brand" style="justify-content:space-between;">
                <a href="{{ route('admin.dashboard') }}" style="display:flex;align-items:center;gap:10px;color:#fff;">
                    <span class="brand-mark" style="width:32px;height:32px;border-radius:9px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M4 20.5v-17c0-.83.67-1.5 1.5-1.5.31 0 .61.1.86.28l13.79 8.5c.72.44.72 1.49 0 1.94l-13.79 8.5A1.5 1.5 0 0 1 4 20.5z"/></svg>
                    </span>
                    <span style="line-height:1.15;">
                        <span style="display:block;font-size:0.95rem;">{{ $siteSettings['site_name'] ?? 'APKFlow' }}</span>
                        <span style="display:block;font-size:0.68rem;font-weight:600;color:#84a395;">Control Center</span>
                    </span>
                </a>
                <button type="button" id="admin-close-btn" class="admin-close-mobile" aria-label="Close menu">×</button>
            </div>

            <div class="admin-nav-section">Overview</div>
            <a href="{{ route('admin.dashboard') }}" class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.apps') }}" class="admin-nav-link {{ request()->routeIs('admin.apps*') ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                <span>Apps &amp; Overrides</span>
            </a>
            <a href="{{ route('admin.reports') }}" class="admin-nav-link {{ request()->routeIs('admin.reports*') ? 'active' : '' }}" style="justify-content:space-between;">
                <span style="display:flex;align-items:center;gap:10px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
                    <span>Reports Inbox</span>
                </span>
                @if(($openReportsCount ?? 0) > 0)
                    <span class="nav-count-badge">{{ $openReportsCount }}</span>
                @endif
            </a>
            <a href="{{ route('admin.logs') }}" class="admin-nav-link {{ request()->routeIs('admin.logs') ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                <span>Download Logs</span>
            </a>

            <div class="admin-nav-section">Monetization &amp; Engine</div>
            <a href="{{ route('admin.ads') }}" class="admin-nav-link {{ request()->routeIs('admin.ads*') ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                <span>Ads Manager (A-Z)</span>
            </a>
            <a href="{{ route('admin.settings', 'downloader') }}" class="admin-nav-link {{ request()->fullUrlIs(route('admin.settings', 'downloader')) ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                <span>Own Engine &amp; API</span>
            </a>
            <a href="{{ route('admin.installer') }}" class="admin-nav-link {{ request()->routeIs('admin.installer*') ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/></svg>
                <span>APK Installer Page</span>
            </a>
            <a href="{{ route('admin.settings', 'security') }}" class="admin-nav-link {{ request()->fullUrlIs(route('admin.settings', 'security')) ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span>Cloudflare Turnstile</span>
            </a>
            <a href="{{ route('admin.settings', 'ads_global') }}" class="admin-nav-link {{ request()->fullUrlIs(route('admin.settings', 'ads_global')) ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33"/></svg>
                <span>Global Ads Controls</span>
            </a>

            <div class="admin-nav-section">SEO &amp; Content</div>
            <a href="{{ route('admin.settings', 'seo') }}" class="admin-nav-link {{ request()->fullUrlIs(route('admin.settings', 'seo')) ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <span>SEO &amp; Verification</span>
            </a>
            <a href="{{ route('admin.settings', 'sitemap') }}" class="admin-nav-link {{ request()->fullUrlIs(route('admin.settings', 'sitemap')) ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                <span>Sitemap &amp; robots.txt</span>
            </a>
            <a href="{{ route('admin.faqs') }}" class="admin-nav-link {{ request()->routeIs('admin.faqs*') ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                <span>FAQ Manager</span>
            </a>
            <a href="{{ route('admin.pages') }}" class="admin-nav-link {{ request()->routeIs('admin.pages*') ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                <span>Legal &amp; CMS Pages</span>
            </a>

            <div class="admin-nav-section">System</div>
            <a href="{{ route('admin.settings', 'general') }}" class="admin-nav-link {{ request()->fullUrlIs(route('admin.settings', 'general')) ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                <span>General &amp; Branding</span>
            </a>
            <a href="{{ route('admin.settings', 'maintenance') }}" class="admin-nav-link {{ request()->fullUrlIs(route('admin.settings', 'maintenance')) ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                <span>Maintenance Mode</span>
            </a>
            <a href="{{ route('admin.profile') }}" class="admin-nav-link {{ request()->routeIs('admin.profile*') ? 'active' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span>Admin Profile</span>
            </a>

            <div style="margin-top: auto; padding-top: 14px; border-top: 1px solid rgba(255,255,255,0.1); display: flex; flex-direction: column; gap: 5px;">
                <a href="{{ route('home') }}" target="_blank" class="admin-nav-link">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    <span>View Live Site</span>
                </a>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="admin-nav-link" style="width:100%;background:none;border:none;cursor:pointer;text-align:left;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Sign Out</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="admin-main">
            <div class="admin-topbar">
                <div>
                    <h1>@yield('heading', 'Dashboard')</h1>
                    <div style="font-size:0.8rem;color:var(--text-muted);margin-top:2px;">Signed in as <strong>{{ auth()->user()->name ?? 'Admin' }}</strong></div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a href="{{ route('sitemap') }}" target="_blank" class="btn btn-outline btn-sm">sitemap.xml</a>
                    <form action="{{ route('admin.cache.clear') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm">Clear Cache</button>
                    </form>
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-error">
                    <ul style="margin:0;padding-left:18px;">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </div>

    <script>
        (function () {
            const openBtn = document.getElementById('admin-menu-toggle');
            const closeBtn = document.getElementById('admin-close-btn');
            const side = document.getElementById('admin-sidebar');
            const back = document.getElementById('admin-backdrop');
            function toggle(state) {
                side?.classList.toggle('open', state);
                back?.classList.toggle('open', state);
                document.body.style.overflow = state ? 'hidden' : '';
            }
            openBtn?.addEventListener('click', () => toggle(true));
            closeBtn?.addEventListener('click', () => toggle(false));
            back?.addEventListener('click', () => toggle(false));
        })();
    </script>
</body>
</html>
