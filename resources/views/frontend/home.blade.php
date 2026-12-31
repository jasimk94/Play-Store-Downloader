@extends('layouts.app')

@section('content')
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <h1>{{ $siteSettings['hero_title'] ?? 'Download APK Files Directly from Google Play' }}</h1>
            <p class="hero-subtitle">
                {{ $siteSettings['hero_subtitle'] ?? 'Paste any Google Play Store link or package name (e.g. com.whatsapp) to view official app details, screenshots, and generate a direct APK download link.' }}
            </p>

            <form action="{{ route('lookup') }}" method="POST" id="lookup-form">
                @csrf
                <div class="search-anchor">
                    <div class="search-card">
                        <div class="search-input-wrap">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            <input
                                type="text"
                                name="query"
                                id="query-input"
                                class="search-input"
                                value="{{ old('query') }}"
                                placeholder="Paste Play Store link or package name (e.g. com.whatsapp)"
                                required
                                autocomplete="off"
                            >
                        </div>
                        <button type="submit" class="btn btn-primary" id="generate-btn">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            <span>Generate Link</span>
                        </button>
                    </div>
                    <div id="suggest-dropdown" class="suggest-dropdown hidden" role="listbox" aria-label="Search suggestions"></div>
                </div>

                <div class="search-meta-row">
                    <div class="chip-list">
                        <span class="chip-label">Popular:</span>
                        @foreach($popularChips as $chip)
                            <button type="button" class="chip" data-pkg="{{ $chip['package'] }}">#{{ $chip['label'] }}</button>
                        @endforeach
                    </div>

                    @if(($siteSettings['show_device_options'] ?? '1') === '1')
                        <button type="button" class="options-toggle" id="options-toggle">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                            <span>Options</span>
                        </button>
                    @endif
                </div>

                @if(($siteSettings['show_device_options'] ?? '1') === '1')
                    <div class="options-drawer hidden" id="options-drawer">
                        <div class="field">
                            <label for="opt-device">Device Type</label>
                            <select name="device_type" id="opt-device" class="control">
                                <option value="Phone">Phone</option>
                                <option value="Tablet">Tablet</option>
                                <option value="Android TV">Android TV</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="opt-arch">Architecture</label>
                            <select name="arch" id="opt-arch" class="control">
                                <option value="arm64-v8a">arm64-v8a (64-bit)</option>
                                <option value="armeabi-v7a">armeabi-v7a (32-bit)</option>
                                <option value="x86_64">x86_64</option>
                                <option value="x86">x86</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="opt-android">Android Version</label>
                            <select name="android_version" id="opt-android" class="control">
                                <option value="Default">Default (Latest)</option>
                                <option value="Android 16">Android 16</option>
                                <option value="Android 15">Android 15</option>
                                <option value="Android 14">Android 14</option>
                                <option value="Android 13">Android 13</option>
                                <option value="Android 12">Android 12</option>
                                <option value="Android 11">Android 11</option>
                                <option value="Android 10">Android 10</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="opt-lang">Language</label>
                            <select name="language" id="opt-lang" class="control">
                                <option value="en">English</option>
                                <option value="bn">Bengali (বাংলা)</option>
                                <option value="hi">Hindi</option>
                                <option value="ar">Arabic</option>
                                <option value="es">Spanish</option>
                                <option value="id">Indonesian</option>
                                <option value="fr">French</option>
                            </select>
                        </div>
                    </div>
                @endif
            </form>

            <div class="trust-strip">
                <span class="trust-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    100% Safe &amp; Verified
                </span>
                <span class="trust-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                    Latest Official Builds
                </span>
                <span class="trust-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    No Login Required
                </span>
            </div>
        </div>

        <div class="hero-visual-card">
            <img src="{{ asset('images/hero-showcase.jpg') }}" alt="Verified Android APK direct download showcase" class="hero-showcase-img">
            <div class="hero-float-bar">
                <span style="display:inline-flex;align-items:center;gap:6px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2.4"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    Verified Checksum &amp; Direct Link
                </span>
                <span class="hero-float-sub">APK &amp; .apks</span>
            </div>
        </div>
    </div>
</section>

<div class="container">
    @include('components.ad-slot', ['key' => 'home_below_search'])
</div>

@if(($siteSettings['show_recent_searches'] ?? '1') === '1' && $recentApps->count())
<section class="section" id="recent-searches">
    <div class="container">
        <div class="section-header">
            <div>
                <h2 class="section-title">Explore Apps</h2>
                <p class="section-subtitle">Popular and recently requested Play Store apps with screenshots &amp; direct download links.</p>
            </div>
            <div class="filter-tabs" role="tablist" aria-label="Filter apps">
                <button type="button" class="filter-tab active" data-tab="recent" role="tab">Recent</button>
                <button type="button" class="filter-tab" data-tab="trending" role="tab">Most Downloaded</button>
                @if($featuredApps->count())
                    <button type="button" class="filter-tab" data-tab="featured" role="tab">Featured</button>
                @endif
            </div>
        </div>

        @foreach(['recent' => $recentApps, 'trending' => $trendingApps, 'featured' => $featuredApps] as $tabKey => $list)
            @if($list->count())
                <div class="recent-grid {{ $tabKey !== 'recent' ? 'hidden' : '' }}" data-tab-pane="{{ $tabKey }}">
                    @foreach($list as $app)
                        <a href="{{ route('app.show', $app->package_name) }}" class="app-tile">
                            @if($app->icon_url)
                                <img src="{{ $app->icon_url }}" alt="{{ $app->name }}" class="app-icon" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                <div class="app-icon" style="display:none;">{{ strtoupper(substr($app->name, 0, 1)) }}</div>
                            @else
                                <div class="app-icon">{{ strtoupper(substr($app->name, 0, 1)) }}</div>
                            @endif
                            <div class="app-tile-body">
                                <div class="app-tile-name">{{ $app->name }}</div>
                                <div class="app-tile-pkg">{{ $app->package_name }}</div>
                                <div class="app-tile-meta">
                                    @if($app->rating)
                                        <span class="pill-mini">★ {{ number_format($app->rating, 1) }}</span>
                                    @endif
                                    @if($app->version_name)<span>v{{ $app->version_name }}</span>@endif
                                    @if($app->file_size_human)<span>· {{ $app->file_size_human }}</span>@endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        @endforeach
    </div>
</section>
@endif

<div class="container">
    @include('components.ad-slot', ['key' => 'home_mid_banner'])
</div>

<section class="section" id="how-it-works" style="background: var(--surface); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border);">
    <div class="container">
        <div class="section-header section-header-center">
            <span class="badge" style="margin-bottom:8px;">4 Simple Steps</span>
            <h2 class="section-title">How It Works</h2>
            <p class="section-subtitle">Fetch metadata, verify safety, and download any Android APK in seconds.</p>
        </div>

        <div class="grid-4">
            <div class="step-card-pro">
                <span class="step-pill-num icon-emerald">Step 01</span>
                <div class="icon-box icon-emerald">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </div>
                <h3>Find the App</h3>
                <p>Open Google Play Store and copy the app URL or package name (e.g. <span class="mono">com.whatsapp</span>).</p>
            </div>
            <div class="step-card-pro">
                <span class="step-pill-num icon-sky">Step 02</span>
                <div class="icon-box icon-sky">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                </div>
                <h3>Inspect Details</h3>
                <p>Preview official Play Store icons, swipeable screenshots, version, file size, and full description.</p>
            </div>
            <div class="step-card-pro">
                <span class="step-pill-num icon-amber">Step 03</span>
                <div class="icon-box icon-amber">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <h3>Processing ({{ $siteSettings['countdown_seconds'] ?? 10 }}s)</h3>
                <p>Wait briefly while we verify the direct download token, show sponsored content, and unlock the gate.</p>
            </div>
            <div class="step-card-pro">
                <span class="step-pill-num icon-teal">Step 04</span>
                <div class="icon-box icon-teal">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                </div>
                <h3>Verify &amp; Download</h3>
                <p>Pass security verification (if enabled) and save the original APK or <span class="mono">.apks</span> bundle directly.</p>
            </div>
        </div>
    </div>
</section>

{{-- Security & Verification Spotlight --}}
<section class="section">
    <div class="container">
        <div class="security-spotlight">
            <div>
                <img src="{{ asset('images/safety-shield.jpg') }}" alt="Verified safe Android APK downloads" class="security-img" loading="lazy">
            </div>
            <div style="display:flex;flex-direction:column;gap:14px;">
                <span class="badge" style="width:fit-content;">Verified &amp; Protected</span>
                <h2 class="section-title">Clean, Unmodified APKs with Checksum Verification</h2>
                <p style="margin:0;color:var(--text-muted);font-size:0.95rem;line-height:1.7;">
                    Every package is checked for integrity before you download. View MD5/SHA-1 hashes, official Google Play metadata, and optional Cloudflare Turnstile bot protection on every download session.
                </p>
                <ul class="safety-list">
                    <li><span class="safety-check">✓</span><span>Original untouched APK &amp; Split Bundle (.apks) files</span></li>
                    <li><span class="safety-check">✓</span><span>No Google account sign-in or browser extension required</span></li>
                    <li><span class="safety-check">✓</span><span>Scan-on-Phone QR codes for instant mobile transfers</span></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="section" id="features" style="padding-top: 10px;">
    <div class="container">
        <div class="section-header section-header-center">
            <span class="badge" style="margin-bottom:8px;">Platform Capabilities</span>
            <h2 class="section-title">Everything You Need in One Downloader</h2>
            <p class="section-subtitle">Colorful, responsive, and built for both mobile visitors and administrators.</p>
        </div>

        <div class="grid-3">
            <div class="card feature-card-pro">
                <div class="icon-box icon-emerald">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                </div>
                <h3>Own Engine + API Choice</h3>
                <p>Switch effortlessly in the Admin Panel between your self-hosted Play Store engine, external APIs, or built-in mirrors.</p>
            </div>
            <div class="card feature-card-pro">
                <div class="icon-box icon-sky">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                </div>
                <h3>Real Icons &amp; Screenshots</h3>
                <p>Automatically pulls official Play Store app icons, crisp swipeable screenshots with lightbox zoom, and full descriptions.</p>
            </div>
            <div class="card feature-card-pro">
                <div class="icon-box icon-amber">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <h3>Cloudflare Turnstile Ready</h3>
                <p>Protect your final download button against bots with Cloudflare Turnstile — configured right in the Admin Panel.</p>
            </div>
            <div class="card feature-card-pro">
                <div class="icon-box icon-indigo">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                </div>
                <h3>Mobile &amp; Desktop Polished</h3>
                <p>Responsive layouts, Dark/Light mode toggle, sticky mobile download bar, and offline QR codes for easy phone transfers.</p>
            </div>
            <div class="card feature-card-pro">
                <div class="icon-box icon-teal">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                </div>
                <h3>Dedicated Bundle Installer</h3>
                <p>Includes a standalone <span class="mono">/apk-installer</span> page where you can upload your own <span class="mono">.apk</span> or direct release link.</p>
            </div>
            <div class="card feature-card-pro">
                <div class="icon-box icon-rose">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                </div>
                <h3>Full A-to-Z Admin Control</h3>
                <p>Manage every ad slot, SEO meta tag, XML sitemap, robots.txt, user reports, overrides, FAQs, and legal pages in one place.</p>
            </div>
        </div>
    </div>
</section>

@if(($siteSettings['installer_enabled'] ?? '1') === '1')
<section class="section" style="padding-top: 10px;">
    <div class="container">
        <div class="installer-promo">
            <div style="display:flex;flex-direction:column;gap:12px;">
                <span class="badge" style="width:fit-content;">Dedicated Android Tool</span>
                <h2 class="section-title">{{ $siteSettings['installer_title'] ?? 'APKFlow Bundle Installer (.apks / .xapk)' }}</h2>
                <p style="margin:0;color:var(--text-muted);font-size:0.95rem;line-height:1.68;">
                    {{ $siteSettings['installer_subtitle'] ?? 'Install Split APKs, App Bundles (.apks / .xapk), and standard .apk files cleanly on Android with one tap.' }}
                </p>
                <div style="display:flex;flex-wrap:wrap;gap:10px;padding-top:4px;">
                    <a href="{{ route('installer.show') }}" class="btn btn-primary">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Get Bundle Installer</span>
                    </a>
                    <a href="{{ route('page.show', 'install-apk-guide') }}" class="btn btn-outline">Install Guide</a>
                </div>
            </div>
            <div>
                <img src="{{ asset('images/installer-banner.jpg') }}" alt="Android Bundle APK Installer" class="installer-promo-img" loading="lazy">
            </div>
        </div>
    </div>
</section>
@endif

@if($faqs->count())
<section class="section" id="faq">
    <div class="container container-narrow">
        <div class="section-header section-header-center">
            <h2 class="section-title">Frequently Asked Questions</h2>
            <p class="section-subtitle">Quick answers to common questions about APK downloads.</p>
        </div>

        <div class="faq-list">
            @foreach($faqs as $faq)
                <details class="faq-item">
                    <summary>{{ $faq->question }}</summary>
                    <div class="faq-answer">{{ $faq->answer }}</div>
                </details>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection

@push('scripts')
<script>
    const toggleBtn = document.getElementById('options-toggle');
    const drawer = document.getElementById('options-drawer');
    if (toggleBtn && drawer) {
        toggleBtn.addEventListener('click', () => drawer.classList.toggle('hidden'));
    }

    document.querySelectorAll('.chip[data-pkg]').forEach(chip => {
        chip.addEventListener('click', () => {
            const input = document.getElementById('query-input');
            input.value = chip.dataset.pkg;
            input.focus();
        });
    });

    const form = document.getElementById('lookup-form');
    const btn = document.getElementById('generate-btn');
    if (form && btn) {
        form.addEventListener('submit', () => {
            btn.disabled = true;
            btn.querySelector('span').textContent = 'Fetching App Details...';
        });
    }

    // Explore Apps filter tabs (Recent / Most Downloaded / Featured)
    document.querySelectorAll('.filter-tab[data-tab]').forEach(tab => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.tab;
            document.querySelectorAll('.filter-tab').forEach(t => t.classList.toggle('active', t === tab));
            document.querySelectorAll('[data-tab-pane]').forEach(p => p.classList.toggle('hidden', p.dataset.tabPane !== target));
        });
    });

    // Live Autocomplete Suggestions from /api/suggest
    const qInput = document.getElementById('query-input');
    const drop = document.getElementById('suggest-dropdown');
    let suggestTimer = null;
    if (qInput && drop) {
        qInput.addEventListener('input', () => {
            const val = qInput.value.trim();
            clearTimeout(suggestTimer);
            if (val.length < 2 || val.includes('http://') || val.includes('https://')) {
                drop.classList.add('hidden');
                return;
            }
            suggestTimer = setTimeout(async () => {
                try {
                    const res = await fetch('/api/suggest?q=' + encodeURIComponent(val));
                    const items = await res.json();
                    if (!items.length) {
                        drop.classList.add('hidden');
                        return;
                    }
                    drop.innerHTML = items.map(it => {
                        const icon = it.icon
                            ? `<img src="${it.icon}" alt="" class="app-icon app-icon-sm" loading="lazy" referrerpolicy="no-referrer">`
                            : `<div class="app-icon app-icon-sm">${(it.name || 'A')[0].toUpperCase()}</div>`;
                        const meta = [it.rating ? `★ ${it.rating}` : '', it.version ? `v${it.version}` : '', it.size || ''].filter(Boolean).join(' · ');
                        return `<a href="${it.url}" class="suggest-item">${icon}<div style="min-width:0;flex:1;"><div style="font-weight:700;font-size:0.9rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${it.name}</div><div class="mono" style="font-size:0.72rem;color:var(--text-muted);">${it.package}${meta ? ' · ' + meta : ''}</div></div></a>`;
                    }).join('');
                    drop.classList.remove('hidden');
                } catch (_) {
                    drop.classList.add('hidden');
                }
            }, 180);
        });
        document.addEventListener('click', e => {
            if (!e.target.closest('.search-anchor')) drop.classList.add('hidden');
        });
    }
</script>
@endpush
