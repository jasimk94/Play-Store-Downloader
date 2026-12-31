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
                                <img src="{{ $app->icon_url }}" alt="{{ $app->name }}" class="app-icon" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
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
            <h2 class="section-title">How It Works</h2>
            <p class="section-subtitle">Get any free Android APK safely in four simple steps.</p>
        </div>

        <div class="grid-4">
            <div class="card" style="background: var(--bg);">
                <div class="step-num">1</div>
                <h3>Find the App</h3>
                <p>Search for your app on Google Play Store and copy its page URL or package name.</p>
            </div>
            <div class="card" style="background: var(--bg);">
                <div class="step-num">2</div>
                <h3>Paste Link / Package</h3>
                <p>Paste the link (or <span class="mono">com.whatsapp</span>) into the search bar and view full details &amp; screenshots.</p>
            </div>
            <div class="card" style="background: var(--bg);">
                <div class="step-num">3</div>
                <h3>Processing ({{ $siteSettings['countdown_seconds'] ?? 10 }}s)</h3>
                <p>Wait briefly while we verify the direct link, show sponsored content, and prepare the download gate.</p>
            </div>
            <div class="card" style="background: var(--bg);">
                <div class="step-num">4</div>
                <h3>Verify &amp; Download</h3>
                <p>Complete security verification (when enabled) and save the original APK straight to your device.</p>
            </div>
        </div>
    </div>
</section>

<section class="section" id="features">
    <div class="container">
        <div class="section-header section-header-center">
            <h2 class="section-title">Key Features</h2>
            <p class="section-subtitle">Engineered for reliability, mobile comfort, and complete admin control.</p>
        </div>

        <div class="grid-3">
            <div class="card">
                <div class="feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                </div>
                <h3>Own Engine + API Choice</h3>
                <p>Switch effortlessly in the Admin Panel between your own self-hosted Play Store engine, external APIs, or hybrid auto-fallback.</p>
            </div>
            <div class="card">
                <div class="feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                </div>
                <h3>Real Icons &amp; Screenshots</h3>
                <p>Automatically pulls official Play Store app icons, crisp swipeable screenshots, full descriptions, ratings, and update dates.</p>
            </div>
            <div class="card">
                <div class="feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <h3>Cloudflare Turnstile Ready</h3>
                <p>Protect your final download button against bots with Cloudflare Turnstile — configure Site &amp; Secret keys right in the Admin Panel.</p>
            </div>
            <div class="card">
                <div class="feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                </div>
                <h3>Mobile &amp; Desktop Polished</h3>
                <p>Responsive layouts, touch-friendly screenshot carousel, sticky mobile download bar, and crisp typography on every screen size.</p>
            </div>
            <div class="card">
                <div class="feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <h3>Server-Enforced Countdown</h3>
                <p>10-second processing timer is enforced with signed MySQL tokens before unlocking post-countdown ads and download access.</p>
            </div>
            <div class="card">
                <div class="feature-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                </div>
                <h3>Full A-to-Z Admin Control</h3>
                <p>Control every ad slot, SEO meta tag, XML sitemap, robots.txt, overrides, FAQs, legal pages, and maintenance mode in one place.</p>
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
                            ? `<img src="${it.icon}" alt="" class="app-icon app-icon-sm" loading="lazy">`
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
