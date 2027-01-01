@extends('layouts.app')

@section('title', ($siteSettings['site_name'] ?? 'APK Downloader') . ' — ' . ($siteSettings['site_tagline'] ?? 'Download APK Files Directly from Google Play'))

@section('content')
    <!-- ========== HERO ========== -->
    <section class="hero" id="hero">
        <div class="hero__glow hero__glow--1" aria-hidden="true"></div>
        <div class="hero__glow hero__glow--2" aria-hidden="true"></div>

        <div class="container">
            <div class="hero__content">
                <div class="hero__badge">
                    <span class="hero__badge-dot" aria-hidden="true"></span>
                    <span>Free &amp; Open Access</span>
                </div>

                <h1 class="hero__title">
                    Download APK Files
                    <span class="hero__title-accent">Directly from Google Play</span>
                </h1>

                <p class="hero__subtitle">
                    {{ $siteSettings['hero_subtitle'] ?? 'Fast, safe, and free. Paste any Google Play Store URL or package name to generate a direct APK download link — no Google account required.' }}
                </p>

                <!-- Glassmorphic Download Form -->
                <form action="{{ route('lookup') }}" method="POST" class="download-form" id="downloadForm" autocomplete="off">
                    @csrf
                    <div class="download-form__tags">
                        @php
                            $chips = !empty($popularChips) ? $popularChips : [
                                ['label' => 'TikTok', 'pkg' => 'com.zhiliaoapp.musically'],
                                ['label' => 'Twitter', 'pkg' => 'com.twitter.android'],
                                ['label' => 'Chrome', 'pkg' => 'com.android.chrome'],
                                ['label' => 'WhatsApp', 'pkg' => 'com.whatsapp'],
                            ];
                        @endphp
                        @foreach($chips as $chip)
                            <button type="button" class="download-form__tag" data-pkg="{{ $chip['package'] ?? $chip['pkg'] ?? '' }}">#{{ $chip['label'] }}</button>
                        @endforeach
                    </div>

                    <div class="download-form__input-row">
                        <div class="download-form__input-wrapper">
                            <svg class="download-form__search-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                            </svg>
                            <input
                                type="text"
                                name="query"
                                id="packageInput"
                                class="download-form__input"
                                value="{{ old('query') }}"
                                placeholder="Paste Google Play URL or package name (e.g. com.whatsapp)"
                                required
                            >
                            <button type="button" class="download-form__config-btn" id="configToggle" title="Device &amp; Architecture Options" aria-expanded="false">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/>
                                </svg>
                            </button>
                        </div>

                        <button type="submit" class="download-form__btn">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                            </svg>
                            <span>Generate Download Link</span>
                        </button>
                    </div>

                    <div class="suggest-box" id="suggestBox"></div>

                    <!-- Expandable Device Config Panel -->
                    <div class="config-panel" id="configPanel">
                        <div class="config-panel__grid">
                            <div class="config-panel__field">
                                <label for="deviceType">Device Type</label>
                                <select id="deviceType" name="device_type">
                                    <option value="phone" selected>Phone / Tablet</option>
                                    <option value="tv">Android TV</option>
                                    <option value="wear">Wear OS</option>
                                </select>
                            </div>
                            <div class="config-panel__field">
                                <label for="arch">Architecture</label>
                                <select id="arch" name="arch">
                                    <option value="default" selected>Default (Universal)</option>
                                    <option value="arm64-v8a">arm64-v8a</option>
                                    <option value="armeabi-v7a">armeabi-v7a</option>
                                    <option value="x86_64">x86_64</option>
                                    <option value="x86">x86</option>
                                </select>
                            </div>
                            <div class="config-panel__field">
                                <label for="androidVer">Android Version</label>
                                <select id="androidVer" name="android_version">
                                    <option value="default" selected>Default</option>
                                    <option value="36">Android 16 (Baklava)</option>
                                    <option value="35">Android 15</option>
                                    <option value="34">Android 14</option>
                                    <option value="33">Android 13</option>
                                    <option value="32">Android 12L</option>
                                    <option value="31">Android 12</option>
                                    <option value="30">Android 11</option>
                                    <option value="29">Android 10</option>
                                    <option value="28">Android 9</option>
                                    <option value="27">Android 8.1</option>
                                    <option value="26">Android 8.0</option>
                                    <option value="25">Android 7.1</option>
                                    <option value="24">Android 7.0</option>
                                    <option value="23">Android 6.0</option>
                                    <option value="22">Android 5.1</option>
                                    <option value="21">Android 5.0</option>
                                </select>
                            </div>
                            <div class="config-panel__field">
                                <label for="lang">Language</label>
                                <select id="lang" name="lang">
                                    <option value="en" selected>English</option>
                                    <option value="es">Spanish</option>
                                    <option value="fr">French</option>
                                    <option value="de">German</option>
                                    <option value="ja">Japanese</option>
                                    <option value="ko">Korean</option>
                                    <option value="zh-CN">Chinese (Simplified)</option>
                                    <option value="zh-TW">Chinese (Traditional)</option>
                                    <option value="pt-BR">Portuguese (Brazil)</option>
                                    <option value="ru">Russian</option>
                                    <option value="ar">Arabic</option>
                                    <option value="hi">Hindi</option>
                                    <option value="id">Indonesian</option>
                                    <option value="th">Thai</option>
                                    <option value="vi">Vietnamese</option>
                                    <option value="tr">Turkish</option>
                                    <option value="it">Italian</option>
                                    <option value="nl">Dutch</option>
                                    <option value="pl">Polish</option>
                                    <option value="sv">Swedish</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </form>

                <!-- Trust Indicators -->
                <div class="hero__trust">
                    <div class="hero__trust-item">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/></svg>
                        <span>100% Safe</span>
                    </div>
                    <div class="hero__trust-divider" aria-hidden="true"></div>
                    <div class="hero__trust-item">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/></svg>
                        <span>Direct from Google</span>
                    </div>
                    <div class="hero__trust-divider" aria-hidden="true"></div>
                    <div class="hero__trust-item">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>
                        <span>No Login Required</span>
                    </div>
                </div>

                <!-- Rating -->
                <div class="hero__rating">
                    <div class="hero__stars" aria-label="Rating: 4.7 out of 5 stars">
                        @for($i = 0; $i < 5; $i++)
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="#FFB800"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                        @endfor
                    </div>
                    <span class="hero__rating-text">4.7/5 from 1,385 users</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ========== RECENT SEARCHES & EXPLORE APPS ========== -->
    <section class="explore-section" id="recent-apps">
        <div class="container">
            <div class="explore-header">
                <div>
                    <h2 class="section__title">Recent Searches &amp; Trending Apps</h2>
                    <p class="section__subtitle">Instant 1-click access to recently fetched Google Play packages</p>
                </div>
                <div class="explore-tabs" role="tablist">
                    <button type="button" class="explore-tab is-active" data-tab="recent">Recent</button>
                    <button type="button" class="explore-tab" data-tab="trending">Trending</button>
                    <button type="button" class="explore-tab" data-tab="featured">Featured</button>
                </div>
            </div>

            @foreach(['recent' => $recentApps, 'trending' => $trendingApps, 'featured' => $featuredApps] as $tabKey => $list)
                <div class="apps-grid" data-tab-panel="{{ $tabKey }}" style="{{ $tabKey === 'recent' ? '' : 'display:none;' }}">
                    @forelse($list as $item)
                        <a href="{{ route('app.show', $item->package_name) }}" class="app-tile">
                            <img
                                src="{{ $item->icon_url ?: asset('images/favicon.svg') }}"
                                alt="{{ $item->name }}"
                                class="app-tile__icon"
                                referrerpolicy="no-referrer"
                                loading="lazy"
                                onerror="this.src='{{ asset('images/favicon.svg') }}';"
                            >
                            <div class="app-tile__body">
                                <div class="app-tile__title">{{ $item->name ?: $item->package_name }}</div>
                                <div class="app-tile__dev">{{ $item->developer ?: $item->package_name }}</div>
                                <div class="app-tile__meta">
                                    <span>{{ $item->version_name ? 'v' . $item->version_name : 'Latest' }}</span>
                                    @if($item->file_size_human)
                                        <span>· {{ $item->file_size_human }}</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="card" style="grid-column: 1 / -1; text-align:center; color:var(--text-secondary);">
                            No apps in this tab yet. Search any Play Store URL above to populate it!
                        </div>
                    @endforelse
                </div>
            @endforeach
        </div>
    </section>

    <!-- ========== HOW IT WORKS ========== -->
    <section class="steps" id="how-it-works">
        <div class="container">
            <h2 class="section__title">How It Works</h2>
            <p class="section__subtitle">Get any APK in four simple steps</p>

            <div class="steps__grid">
                <div class="steps__card">
                    <div class="steps__number">1</div>
                    <div class="steps__icon">
                        <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                    </div>
                    <h3 class="steps__title">Find the App</h3>
                    <p class="steps__desc">Open Google Play Store, search for your app or game, and copy the URL from your browser.</p>
                </div>

                <div class="steps__connector" aria-hidden="true">
                    <svg viewBox="0 0 48 24" width="44" height="24"><path d="M4 12h32m-8-6l8 6-8 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" opacity="0.3"/></svg>
                </div>

                <div class="steps__card">
                    <div class="steps__number">2</div>
                    <div class="steps__icon">
                        <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 012 2v14a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/></svg>
                    </div>
                    <h3 class="steps__title">Paste URL</h3>
                    <p class="steps__desc">Paste the Play Store link or package ID into the search box above.</p>
                </div>

                <div class="steps__connector" aria-hidden="true">
                    <svg viewBox="0 0 48 24" width="44" height="24"><path d="M4 12h32m-8-6l8 6-8 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" opacity="0.3"/></svg>
                </div>

                <div class="steps__card">
                    <div class="steps__number">3</div>
                    <div class="steps__icon">
                        <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
                    </div>
                    <h3 class="steps__title">Configure</h3>
                    <p class="steps__desc">Optionally choose Android version, architecture, or device type for a specific build.</p>
                </div>

                <div class="steps__connector" aria-hidden="true">
                    <svg viewBox="0 0 48 24" width="44" height="24"><path d="M4 12h32m-8-6l8 6-8 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" opacity="0.3"/></svg>
                </div>

                <div class="steps__card">
                    <div class="steps__number">4</div>
                    <div class="steps__icon">
                        <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    </div>
                    <h3 class="steps__title">Download</h3>
                    <p class="steps__desc">Click "Generate" and save the original APK/APKS file directly to your device.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ========== KEY FEATURES ========== -->
    <section class="features" id="features">
        <div class="container">
            <h2 class="section__title">Key Features</h2>
            <p class="section__subtitle">Everything you need to download Android apps safely</p>

            <div class="features__grid">
                <article class="features__card">
                    <div class="features__card-glow" aria-hidden="true"></div>
                    <div class="features__card-icon features__card-icon--green">
                        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <h3>100% Original Files</h3>
                    <p>Files are fetched directly from Google servers. Untouched, unmodified, and verified safe to install.</p>
                </article>

                <article class="features__card">
                    <div class="features__card-glow" aria-hidden="true"></div>
                    <div class="features__card-icon features__card-icon--blue">
                        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>
                    </div>
                    <h3>Bypass Region Locks</h3>
                    <p>Download apps not available in your country. Override geo-restrictions effortlessly.</p>
                </article>

                <article class="features__card">
                    <div class="features__card-glow" aria-hidden="true"></div>
                    <div class="features__card-icon features__card-icon--purple">
                        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </div>
                    <h3>Split APKs &amp; OBB Support</h3>
                    <p>Download large games and modern Android App Bundles packaged neatly as .apks archives.</p>
                </article>

                <article class="features__card">
                    <div class="features__card-glow" aria-hidden="true"></div>
                    <div class="features__card-icon features__card-icon--orange">
                        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                    </div>
                    <h3>All Devices</h3>
                    <p>Works for phones, tablets, Android TV, Wear OS watches, and emulators.</p>
                </article>

                <article class="features__card">
                    <div class="features__card-glow" aria-hidden="true"></div>
                    <div class="features__card-icon features__card-icon--cyan">
                        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                    </div>
                    <h3>Custom Architecture</h3>
                    <p>Choose specific APK variants — arm64-v8a, armeabi-v7a, x86_64, or x86.</p>
                </article>

                <article class="features__card">
                    <div class="features__card-glow" aria-hidden="true"></div>
                    <div class="features__card-icon features__card-icon--pink">
                        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                    </div>
                    <h3>No Login Required</h3>
                    <p>No Google account needed. Just paste your link and download instantly — zero friction.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- ========== BUNDLE APK INSTALLER PROMO ========== -->
    <section class="installer-promo">
        <div class="container">
            <div class="installer-promo__card">
                <div>
                    <span class="badge" style="margin-bottom:12px;">Split APK / XAPK Tool</span>
                    <h2 style="font-size:clamp(1.4rem,2.6vw,1.9rem);margin-bottom:10px;">Installing .APKS or Split Bundles?</h2>
                    <p style="color:var(--text-secondary);margin-bottom:20px;line-height:1.65;">
                        Modern Play Store apps ship as multi-APK bundles. Download our dedicated Bundle APK Installer to install any <code>.apks</code>, <code>.xapk</code>, or <code>.apkm</code> package on Android in one tap.
                    </p>
                    <a href="{{ route('installer.show') }}" class="btn btn-primary">Open Bundle APK Installer</a>
                </div>
                <div>
                    <img src="{{ asset('images/installer-banner.jpg') }}" alt="Bundle APK Installer" class="installer-promo__img">
                </div>
            </div>
        </div>
    </section>

    <!-- ========== FAQ ========== -->
    <section class="faq" id="faq">
        <div class="container">
            <h2 class="section__title">Frequently Asked Questions</h2>
            <p class="section__subtitle">Got questions? We've got answers</p>

            <div class="faq__list">
                @forelse($faqs as $faq)
                    <div class="faq__item">
                        <button class="faq__question" aria-expanded="false" type="button">
                            <span>{{ $faq->question }}</span>
                            <svg class="faq__chevron" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                        </button>
                        <div class="faq__answer" role="region">
                            <p>{{ $faq->answer }}</p>
                        </div>
                    </div>
                @empty
                    <div class="faq__item">
                        <button class="faq__question" aria-expanded="false" type="button">
                            <span>Is this APK Downloader safe?</span>
                            <svg class="faq__chevron" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
                        </button>
                        <div class="faq__answer" role="region">
                            <p>Yes. We fetch original APK files directly from Google Play Store servers. The files are untouched, unmodded, and safe to install.</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        // Quick tag chips
        document.querySelectorAll('.download-form__tag').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById('packageInput');
                if (input) {
                    input.value = btn.getAttribute('data-pkg');
                    input.focus();
                }
            });
        });

        // Expandable Config Panel
        var cfgBtn = document.getElementById('configToggle');
        var cfgPanel = document.getElementById('configPanel');
        if (cfgBtn && cfgPanel) {
            cfgBtn.addEventListener('click', function () {
                var open = cfgPanel.classList.toggle('is-open');
                cfgBtn.classList.toggle('is-active', open);
                cfgBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        // Explore Tabs
        document.querySelectorAll('.explore-tab').forEach(function (tab) {
            tab.addEventListener('click', function () {
                var target = tab.getAttribute('data-tab');
                document.querySelectorAll('.explore-tab').forEach(function (t) { t.classList.remove('is-active'); });
                tab.classList.add('is-active');
                document.querySelectorAll('[data-tab-panel]').forEach(function (panel) {
                    panel.style.display = panel.getAttribute('data-tab-panel') === target ? 'grid' : 'none';
                });
            });
        });

        // FAQ Accordion
        document.querySelectorAll('.faq__question').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var item = btn.closest('.faq__item');
                var isOpen = item.classList.toggle('is-open');
                btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });
        });

        // Live Autocomplete (/api/suggest)
        var input = document.getElementById('packageInput');
        var box = document.getElementById('suggestBox');
        var timer = null;
        if (input && box) {
            input.addEventListener('input', function () {
                clearTimeout(timer);
                var q = input.value.trim();
                if (q.length < 2 || q.includes('play.google.com')) {
                    box.classList.remove('is-open');
                    return;
                }
                timer = setTimeout(function () {
                    fetch('{{ route("api.suggest") }}?q=' + encodeURIComponent(q))
                        .then(function (r) { return r.json(); })
                        .then(function (items) {
                            if (!Array.isArray(items) || items.length === 0) {
                                box.classList.remove('is-open');
                                return;
                            }
                            box.innerHTML = items.map(function (it) {
                                return '<a href="' + (it.url || '/app/' + encodeURIComponent(it.package)) + '" class="suggest-item">' +
                                    '<img src="' + (it.icon || '{{ asset("images/favicon.svg") }}') + '" referrerpolicy="no-referrer" alt="">' +
                                    '<div><div class="suggest-item__title">' + (it.name || it.package) + '</div><div class="suggest-item__sub">' + it.package + (it.size ? ' · ' + it.size : '') + '</div></div>' +
                                    '</a>';
                            }).join('');
                            box.classList.add('is-open');
                        })
                        .catch(function () { box.classList.remove('is-open'); });
                }, 220);
            });

            document.addEventListener('click', function (e) {
                if (!e.target.closest('#downloadForm')) {
                    box.classList.remove('is-open');
                }
            });
        }
    })();
</script>
@endpush
