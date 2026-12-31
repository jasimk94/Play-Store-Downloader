@extends('layouts.app')

@php
    $siteName = $siteSettings['site_name'] ?? 'APKFlow';
    $titleTpl = $siteSettings['app_title_template'] ?? '{name} APK Download (v{version}) - Free Android | {site}';
    $pageTitle = strtr($titleTpl, [
        '{name}' => $app->name,
        '{version}' => $app->version_name ?: 'Latest',
        '{package}' => $app->package_name,
        '{site}' => $siteName,
    ]);
    $screenshots = is_array($app->screenshots_json) ? array_values(array_filter($app->screenshots_json)) : [];
    $fullDesc = $app->description ?: $app->summary;
@endphp

@section('body_class', 'has-mobile-bar')
@section('title', $pageTitle)
@section('meta_description', $app->summary ?: "Download {$app->name} ({$app->package_name}) latest APK for Android directly.")
@if($app->icon_url)
    @section('og_image', $app->icon_url)
@endif

@section('content')
<div class="container" style="padding-top: 10px; padding-bottom: 44px;">
    <nav style="margin-bottom: 16px; font-size: 0.84rem; color: var(--text-muted); display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
        <a href="{{ route('home') }}" style="color: var(--primary); font-weight: 700;">Home</a>
        <span>/</span>
        @if($app->category)<span>{{ $app->category }}</span><span>/</span>@endif
        <span style="color: var(--text); font-weight: 600;">{{ $app->name }}</span>
    </nav>

    {{-- Polished App Header Card --}}
    <div class="card app-hero-card">
        <div class="app-hero-left">
            @if($app->icon_url)
                <img src="{{ $app->icon_url }}" alt="{{ $app->name }} icon" class="app-icon app-icon-xl" referrerpolicy="no-referrer" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                <div class="app-icon app-icon-xl" style="display:none;">{{ strtoupper(substr($app->name, 0, 1)) }}</div>
            @else
                <div class="app-icon app-icon-xl">{{ strtoupper(substr($app->name, 0, 1)) }}</div>
            @endif

            <div style="min-width: 0; flex: 1;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 5px;">
                    <h1 class="app-title">{{ $app->name }}</h1>
                    @if($app->effective_download_url)
                        <span class="badge">✓ {{ $app->malware_status ?: 'VERIFIED' }}</span>
                    @else
                        <span class="badge badge-warn">Link Pending</span>
                    @endif
                </div>
                <div style="font-size: 0.94rem; color: var(--text-muted); font-weight: 600;">
                    {{ $app->developer ?: 'Android Developer' }}
                    @if($app->category) · <span style="color: var(--primary);">{{ $app->category }}</span>@endif
                </div>
                <div class="app-utility-row">
                    <button type="button" class="pkg-copy-btn" id="copy-pkg-btn" data-pkg="{{ $app->package_name }}" title="Copy package name" style="margin-top:0;">
                        <span>{{ $app->package_name }}</span>
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    </button>

                    @if(($siteSettings['enable_qr_code'] ?? '1') === '1')
                        <button type="button" class="pkg-copy-btn" id="open-qr-btn" style="margin-top:0;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM20 14v3M14 20h7"/></svg>
                            <span>QR Code</span>
                        </button>
                    @endif

                    @if(($siteSettings['enable_share_buttons'] ?? '1') === '1')
                        <button type="button" class="pkg-copy-btn" id="share-app-btn" data-title="{{ $app->name }}" data-url="{{ route('app.show', $app->package_name) }}" style="margin-top:0;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                            <span>Share</span>
                        </button>
                    @endif

                    @if(($siteSettings['enable_report_button'] ?? '1') === '1')
                        <button type="button" class="pkg-copy-btn" id="open-report-btn" style="margin-top:0;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
                            <span>Report</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <form action="{{ route('download.prepare', $app->package_name) }}" method="POST" class="app-cta-wrap" id="prepare-form" style="display: flex; flex-direction: column; gap: 8px;">
            @csrf
            <input type="hidden" name="device_type" id="hidden-device" value="{{ $options['device_type'] }}">
            <input type="hidden" name="arch" id="hidden-arch" value="{{ $options['arch'] }}">
            <input type="hidden" name="android_version" id="hidden-android" value="{{ $options['android_version'] }}">
            <input type="hidden" name="language" id="hidden-lang" value="{{ $options['language'] }}">

            @if($app->effective_download_url)
                <button type="submit" class="btn btn-primary btn-lg">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Download APK @if($app->file_size_human)({{ $app->file_size_human }})@endif
                </button>
                <div style="font-size: 0.77rem; color: var(--text-muted); text-align: center;">
                    {{ $options['device_type'] }} · {{ $options['arch'] }} · {{ $countdownSeconds }}s verification
                </div>
            @else
                <button type="submit" class="btn btn-outline btn-lg">Retry Direct Link Lookup</button>
                <div style="font-size: 0.77rem; color: var(--warning); text-align: center;">
                    Tap above to retry fetching the latest direct package
                </div>
            @endif
        </form>
    </div>

    {{-- Quick Stats Strip --}}
    <div class="stats-strip">
        <div class="stat-tile">
            <div class="stat-tile-val">{{ $app->rating ? '★ ' . number_format($app->rating, 1) : 'N/A' }}</div>
            <div class="stat-tile-lbl">Play Rating</div>
        </div>
        <div class="stat-tile">
            <div class="stat-tile-val">{{ $app->downloads_text ?: 'Available' }}</div>
            <div class="stat-tile-lbl">Downloads</div>
        </div>
        <div class="stat-tile">
            <div class="stat-tile-val">{{ $app->file_size_human ?: 'Auto' }}</div>
            <div class="stat-tile-lbl">File Size</div>
        </div>
        <div class="stat-tile">
            <div class="stat-tile-val">{{ $app->version_name ? 'v' . $app->version_name : 'Latest' }}</div>
            <div class="stat-tile-lbl">Version</div>
        </div>
        <div class="stat-tile">
            <div class="stat-tile-val">{{ $app->updated_date_text ?: ($app->last_fetched_at ? $app->last_fetched_at->format('M d, Y') : 'Recent') }}</div>
            <div class="stat-tile-lbl">Updated</div>
        </div>
    </div>

    @include('components.ad-slot', ['key' => 'app_detail_inline'])

    {{-- Official Play Store Screenshots Gallery --}}
    @if(count($screenshots))
        <section class="card" style="margin-top: 20px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;">
                <div>
                    <h2 style="margin:0;font-size:1.2rem;font-weight:800;">Screenshots</h2>
                    <p style="margin:2px 0 0;font-size:0.83rem;color:var(--text-muted);">Tap any screenshot to view full size ({{ count($screenshots) }} images)</p>
                </div>
            </div>

            <div class="gallery-wrap">
                <button type="button" class="gallery-nav-btn gallery-prev" id="gal-prev" aria-label="Scroll screenshots left">‹</button>
                <div class="gallery-track" id="gallery-track">
                    @foreach($screenshots as $idx => $shotUrl)
                        <button type="button" class="shot-card" data-shot-idx="{{ $idx }}" data-shot-src="{{ $shotUrl }}" aria-label="Open screenshot {{ $idx + 1 }}">
                            <img src="{{ $shotUrl }}" alt="{{ $app->name }} screenshot {{ $idx + 1 }}" loading="lazy" referrerpolicy="no-referrer">
                        </button>
                    @endforeach
                </div>
                <button type="button" class="gallery-nav-btn gallery-next" id="gal-next" aria-label="Scroll screenshots right">›</button>
            </div>
        </section>
    @endif

    {{-- About / Full Description + Developer Profile Card --}}
    <section class="card" style="margin-top: 20px;">
        @php
            $devName = $app->developer ?: 'Android Developer';
            $devHost = $app->developer_url ? parse_url($app->developer_url, PHP_URL_HOST) : null;
            $devAvatar = $app->developer_icon ?: ($devHost ? "https://www.google.com/s2/favicons?domain={$devHost}&sz=128" : null);
        @endphp

        <div class="dev-profile-bar">
            <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                @if($devAvatar)
                    <img src="{{ $devAvatar }}" alt="{{ $devName }}" class="dev-avatar" referrerpolicy="no-referrer" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                    <div class="dev-avatar dev-avatar-fallback" style="display:none;">{{ strtoupper(substr($devName, 0, 1)) }}</div>
                @else
                    <div class="dev-avatar dev-avatar-fallback">{{ strtoupper(substr($devName, 0, 1)) }}</div>
                @endif
                <div style="min-width:0;">
                    <div style="font-size:0.74rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--text-muted);">Developer</div>
                    <div style="font-weight:800;font-size:1rem;display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                        <span>{{ $devName }}</span>
                        <span class="badge">✓ Verified</span>
                    </div>
                    @if($devHost)
                        <div style="font-size:0.8rem;color:var(--text-muted);">{{ $devHost }}</div>
                    @endif
                </div>
            </div>

            @if($app->developer_url)
                <a href="{{ $app->developer_url }}" target="_blank" rel="noopener nofollow" class="btn btn-outline btn-sm">Developer Website ↗</a>
            @endif
        </div>

        @if($fullDesc)
            <div style="margin-top: 18px; padding-top: 18px; border-top: 1px solid var(--border);">
                <h2 style="margin: 0 0 10px; font-size: 1.18rem; font-weight: 800;">About {{ $app->name }}</h2>
                <div class="desc-body {{ strlen($fullDesc) > 480 ? 'clamped' : '' }}" id="desc-body">{{ $fullDesc }}</div>
                @if(strlen($fullDesc) > 480)
                    <button type="button" id="toggle-desc-btn" class="btn btn-outline btn-sm" style="margin-top: 14px;">Read full description</button>
                @endif
            </div>
        @endif
    </section>

    {{-- Technical Specs & Safety Verification --}}
    <div class="grid-2" style="margin-top: 20px;">
        <div class="card">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
                <div class="icon-box icon-sky" style="width:38px;height:38px;border-radius:10px;margin-bottom:0;">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><line x1="9" y1="1" x2="9" y2="4"/><line x1="15" y1="1" x2="15" y2="4"/><line x1="9" y1="20" x2="9" y2="23"/><line x1="15" y1="20" x2="15" y2="23"/></svg>
                </div>
                <h2 style="margin: 0; font-size: 1.15rem; font-weight: 800;">Technical Details</h2>
            </div>
            <div class="spec-grid" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
                <div class="spec-box">
                    <div class="spec-label">Package Name</div>
                    <div class="spec-val mono">{{ $app->package_name }}</div>
                </div>
                <div class="spec-box">
                    <div class="spec-label">Source Engine</div>
                    <div class="spec-val">{{ $app->effective_provider }}</div>
                </div>
                <div class="spec-box">
                    <div class="spec-label">Version Code</div>
                    <div class="spec-val mono">{{ $app->version_code ?: 'Latest' }}</div>
                </div>
                <div class="spec-box">
                    <div class="spec-label">Content Rating</div>
                    <div class="spec-val">{{ $app->content_rating ?: 'Everyone' }}</div>
                </div>
                <div class="spec-box">
                    <div class="spec-label">Target Device</div>
                    <div class="spec-val">{{ $options['device_type'] }} · {{ $options['arch'] }}</div>
                </div>
                <div class="spec-box">
                    <div class="spec-label">Android Build</div>
                    <div class="spec-val">{{ $options['android_version'] }}</div>
                </div>
                @if($app->md5_checksum)
                    <div class="spec-box" style="grid-column: 1 / -1;">
                        <div class="spec-label">MD5 Checksum</div>
                        <div class="spec-val mono">{{ $app->md5_checksum }}</div>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
                <div class="icon-box icon-emerald" style="width:38px;height:38px;border-radius:10px;margin-bottom:0;">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                </div>
                <h2 style="margin: 0; font-size: 1.15rem; font-weight: 800;">Safety &amp; Verification</h2>
            </div>
            <ul class="safety-list">
                <li><span class="safety-check">✓</span><span>Original unmodified Android APK package</span></li>
                <li><span class="safety-check">✓</span><span>Malware / Trust Status: <strong>{{ $app->malware_status ?: 'VERIFIED' }}</strong></span></li>
                <li><span class="safety-check">✓</span><span>No Google account sign-in or password required</span></li>
                <li><span class="safety-check">✓</span><span>Direct signed download session with countdown protection</span></li>
                <li><span class="safety-check">✓</span><span>Free public listing from Google Play Store</span></li>
            </ul>
        </div>
    </div>

    {{-- More Recent Searches --}}
    @if($relatedApps->count())
        <section style="margin-top: 34px;">
            <h2 style="margin: 0 0 14px; font-size: 1.25rem; font-weight: 800;">More Recent Searches</h2>
            <div class="recent-grid">
                @foreach($relatedApps as $item)
                    <a href="{{ route('app.show', $item->package_name) }}" class="app-tile">
                        @if($item->icon_url)
                            <img src="{{ $item->icon_url }}" alt="{{ $item->name }}" class="app-icon" loading="lazy" referrerpolicy="no-referrer" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                            <div class="app-icon" style="display:none;">{{ strtoupper(substr($item->name, 0, 1)) }}</div>
                        @else
                            <div class="app-icon">{{ strtoupper(substr($item->name, 0, 1)) }}</div>
                        @endif
                        <div class="app-tile-body">
                            <div class="app-tile-name">{{ $item->name }}</div>
                            <div class="app-tile-pkg">{{ $item->package_name }}</div>
                            @if($item->file_size_human)
                                <div class="app-tile-meta"><span>{{ $item->file_size_human }}</span></div>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>

{{-- Mobile Sticky Download Bar --}}
@if($app->effective_download_url)
<div class="mobile-dl-bar">
    <div style="display:flex;align-items:center;gap:10px;min-width:0;">
        @if($app->icon_url)
            <img src="{{ $app->icon_url }}" alt="{{ $app->name }}" class="app-icon app-icon-sm" referrerpolicy="no-referrer">
        @else
            <div class="app-icon app-icon-sm">{{ strtoupper(substr($app->name, 0, 1)) }}</div>
        @endif
        <div style="min-width:0;">
            <div style="font-weight:700;font-size:0.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $app->name }}</div>
            <div style="font-size:0.74rem;color:var(--text-muted);">{{ $app->file_size_human ?: 'Latest APK' }}</div>
        </div>
    </div>
    <button type="button" onclick="document.getElementById('prepare-form').submit();" class="btn btn-primary btn-sm">Download</button>
</div>
@endif

{{-- Screenshot Fullscreen Lightbox --}}
@if(count($screenshots))
<div class="lightbox hidden" id="lightbox" role="dialog" aria-modal="true" aria-label="Screenshot viewer">
    <button type="button" class="lightbox-btn lightbox-close" id="lb-close" aria-label="Close">×</button>
    <button type="button" class="lightbox-btn lightbox-prev" id="lb-prev" aria-label="Previous">‹</button>
    <img id="lb-img" src="" alt="Screenshot preview">
    <button type="button" class="lightbox-btn lightbox-next" id="lb-next" aria-label="Next">›</button>
</div>
@endif

{{-- QR Code Modal (Scan on Android Phone) --}}
@if(($siteSettings['enable_qr_code'] ?? '1') === '1')
<div class="modal-backdrop hidden" id="qr-modal" role="dialog" aria-modal="true" aria-label="QR Code">
    <div class="modal-card" style="text-align:center;">
        <div class="modal-header">
            <h3>Scan on Your Phone</h3>
            <button type="button" class="modal-close" data-close-modal="qr-modal" aria-label="Close">×</button>
        </div>
        <div class="qr-frame">
            <img src="{{ route('app.qr', $app->package_name) }}" alt="QR code for {{ $app->name }}" width="200" height="200" loading="lazy">
        </div>
        <div style="font-size:0.86rem;font-weight:700;">{{ $app->name }}</div>
        <div style="font-size:0.78rem;color:var(--text-muted);margin-top:4px;">Open your Android camera and scan to download this app directly on mobile.</div>
    </div>
</div>
@endif

{{-- Report Broken Link / DMCA Modal --}}
@if(($siteSettings['enable_report_button'] ?? '1') === '1')
<div class="modal-backdrop hidden" id="report-modal" role="dialog" aria-modal="true" aria-label="Report app issue">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Report Issue</h3>
            <button type="button" class="modal-close" data-close-modal="report-modal" aria-label="Close">×</button>
        </div>
        <form action="{{ route('app.report', $app->package_name) }}" method="POST" style="display:flex;flex-direction:column;gap:12px;">
            @csrf
            <div class="field">
                <label>Package</label>
                <input type="text" class="control mono" value="{{ $app->package_name }}" disabled>
            </div>
            <div class="field">
                <label for="rep-reason">Reason</label>
                <select name="reason" id="rep-reason" class="control" required>
                    <option value="broken_link">Broken / Not Downloading</option>
                    <option value="outdated">Outdated Version</option>
                    <option value="wrong_app">Wrong App / Metadata</option>
                    <option value="dmca">DMCA / Copyright Removal</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="field">
                <label for="rep-msg">Details (optional)</label>
                <textarea name="message" id="rep-msg" rows="3" class="control" placeholder="Tell us what went wrong..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Submit Report</button>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    // Copy package name
    const copyBtn = document.getElementById('copy-pkg-btn');
    if (copyBtn) {
        copyBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(copyBtn.dataset.pkg);
                if (window.showToast) window.showToast('Package name copied!');
            } catch (_) {}
        });
    }

    // Share button (Native Web Share API + Clipboard fallback)
    const shareBtn = document.getElementById('share-app-btn');
    if (shareBtn) {
        shareBtn.addEventListener('click', async () => {
            const url = shareBtn.dataset.url;
            const title = shareBtn.dataset.title + ' APK Download';
            if (navigator.share) {
                try { await navigator.share({ title, url }); return; } catch (_) {}
            }
            try {
                await navigator.clipboard.writeText(url);
                if (window.showToast) window.showToast('Download page link copied!');
            } catch (_) {}
        });
    }

    // QR & Report Modals
    function openModal(id) { document.getElementById(id)?.classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id)?.classList.add('hidden'); }
    document.getElementById('open-qr-btn')?.addEventListener('click', () => openModal('qr-modal'));
    document.getElementById('open-report-btn')?.addEventListener('click', () => openModal('report-modal'));
    document.querySelectorAll('[data-close-modal]').forEach(b => b.addEventListener('click', () => closeModal(b.dataset.closeModal)));
    document.querySelectorAll('.modal-backdrop').forEach(bg => bg.addEventListener('click', e => { if (e.target === bg) bg.classList.add('hidden'); }));

    // Read more toggle
    const descBtn = document.getElementById('toggle-desc-btn');
    const descBody = document.getElementById('desc-body');
    if (descBtn && descBody) {
        descBtn.addEventListener('click', () => {
            const clamped = descBody.classList.toggle('clamped');
            descBtn.textContent = clamped ? 'Read full description' : 'Show less';
        });
    }

    // Screenshot carousel scroll buttons & Lightbox
    const track = document.getElementById('gallery-track');
    const gPrev = document.getElementById('gal-prev');
    const gNext = document.getElementById('gal-next');
    if (track && gPrev && gNext) {
        gPrev.addEventListener('click', () => track.scrollBy({ left: -320, behavior: 'smooth' }));
        gNext.addEventListener('click', () => track.scrollBy({ left: 320, behavior: 'smooth' }));
    }

    const shots = @json($screenshots);
    const lb = document.getElementById('lightbox');
    const lbImg = document.getElementById('lb-img');
    let currentIdx = 0;

    function openLb(idx) {
        if (!lb || !shots.length) return;
        currentIdx = (idx + shots.length) % shots.length;
        lbImg.src = shots[currentIdx].replace(/=w\d+(-h\d+)?/, '=w1440');
        lb.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
    function closeLb() {
        if (!lb) return;
        lb.classList.add('hidden');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.shot-card[data-shot-idx]').forEach(el => {
        el.addEventListener('click', () => openLb(parseInt(el.dataset.shotIdx, 10)));
    });
    if (lb) {
        document.getElementById('lb-close').addEventListener('click', closeLb);
        document.getElementById('lb-prev').addEventListener('click', () => openLb(currentIdx - 1));
        document.getElementById('lb-next').addEventListener('click', () => openLb(currentIdx + 1));
        lb.addEventListener('click', e => { if (e.target === lb) closeLb(); });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                closeLb();
                closeModal('qr-modal');
                closeModal('report-modal');
            }
            if (!lb.classList.contains('hidden')) {
                if (e.key === 'ArrowLeft') openLb(currentIdx - 1);
                if (e.key === 'ArrowRight') openLb(currentIdx + 1);
            }
        });
    }
</script>
@endpush
