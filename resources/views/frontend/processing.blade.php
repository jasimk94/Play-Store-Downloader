@extends('layouts.app')

@section('title', "Preparing {$app->name} APK Download...")

@if($turnstileEnabled)
    @push('head')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endpush
@endif

@section('content')
<div class="container">
    <div class="card processing-card">
        {{-- App Identity Strip --}}
        <div class="proc-app-strip">
            @if($app->icon_url)
                <img src="{{ $app->icon_url }}" alt="{{ $app->name }}" class="app-icon app-icon-sm" referrerpolicy="no-referrer" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                <div class="app-icon app-icon-sm" style="display:none;">{{ strtoupper(substr($app->name, 0, 1)) }}</div>
            @else
                <div class="app-icon app-icon-sm">{{ strtoupper(substr($app->name, 0, 1)) }}</div>
            @endif
            <div style="min-width:0;flex:1;">
                <div style="font-weight:800;font-size:0.98rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $app->name }}</div>
                <div class="mono" style="font-size:0.74rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    {{ $app->package_name }} @if($app->version_name)· v{{ $app->version_name }}@endif @if($app->file_size_human)· {{ $app->file_size_human }}@endif
                </div>
                <div style="font-size:0.72rem;color:var(--text-muted);margin-top:2px;">
                    {{ $token->device_type ?: 'Phone' }} · {{ $token->arch ?: 'arm64-v8a' }} · {{ $token->android_version ?: 'Default' }}
                </div>
            </div>
            <span class="badge">{{ $app->malware_status ?: 'VERIFIED' }}</span>
        </div>

        <h1 style="margin: 6px 0 6px; font-size: clamp(1.35rem, 3vw, 1.75rem); font-weight: 800;">
            Preparing Your Download
        </h1>
        <p id="status-message" style="margin: 0; color: var(--text-muted); font-size: 0.93rem;">
            Please wait while we verify the latest APK package and unlock your direct link.
        </p>

        <div class="countdown-ring-wrap">
            <svg viewBox="0 0 120 120">
                <circle cx="60" cy="60" r="52" stroke="var(--border)" stroke-width="8" fill="none"></circle>
                <circle id="progress-ring" cx="60" cy="60" r="52" stroke="var(--primary)" stroke-width="8" fill="none" stroke-linecap="round" stroke-dasharray="326.73" stroke-dashoffset="0" style="transition: stroke-dashoffset 1s linear;"></circle>
            </svg>
            <div class="countdown-ring-val">
                <strong id="countdown-value">{{ $remaining }}</strong>
                <span>seconds</span>
            </div>
        </div>

        <div class="step-pills">
            <span class="step-pill done">1. App Verified</span>
            <span class="step-pill {{ $remaining <= ($totalWait / 2) ? 'done' : '' }}" id="step-verify">2. Preparing Link</span>
            <span class="step-pill {{ $remaining === 0 ? 'done' : '' }}" id="step-ready">3. Ready to Download</span>
        </div>

        {{-- Optional smaller ad shown DURING countdown --}}
        @include('components.ad-slot', ['key' => 'processing_during_timer'])

        {{-- Waiting notice before post-10s ad unlocks --}}
        <div id="ad-wait-notice" class="{{ $remaining === 0 ? 'hidden' : '' }}" style="padding: 13px 16px; border-radius: var(--radius-md); background: var(--surface-muted); color: var(--text-muted); font-size: 0.85rem;">
            Sponsored banner &amp; final download button unlock in <strong id="wait-inline">{{ $remaining }}</strong>s...
        </div>

        {{-- Main Post-10s Ad Slot (revealed when countdown hits 0!) --}}
        <div id="post-countdown-ad" class="{{ $remaining > 0 ? 'hidden' : '' }}" style="margin-top: 16px;">
            @include('components.ad-slot', ['key' => 'processing_after_timer'])
        </div>

        {{-- Ready Download Action (+ Optional Cloudflare Turnstile CAPTCHA configured in Admin Panel) --}}
        <div id="download-ready-box" class="{{ $remaining > 0 ? 'hidden' : '' }}" style="margin-top: 20px;">
            @if($turnstileEnabled)
                <form action="{{ route('download.execute', $token->token) }}" method="POST" id="final-download-form">
                    @csrf
                    <div class="turnstile-box">
                        <div class="turnstile-label">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            Security Verification (Cloudflare Turnstile)
                        </div>
                        <div
                            class="cf-turnstile"
                            data-sitekey="{{ $turnstileSiteKey }}"
                            data-theme="{{ $turnstileTheme }}"
                            data-callback="onTurnstileSolved"
                            data-expired-callback="onTurnstileExpired"
                        ></div>
                    </div>

                    <button type="submit" id="direct-download-btn" class="btn btn-primary btn-lg" style="width: 100%; max-width: 390px;" disabled>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Complete Check to Download</span>
                    </button>
                </form>
            @else
                <a href="{{ route('download.execute', $token->token) }}" id="direct-download-btn" class="btn btn-primary btn-lg" style="width: 100%; max-width: 390px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Download APK Now @if($app->file_size_human)({{ $app->file_size_human }})@endif</span>
                </a>
            @endif

            <div style="margin-top: 12px; font-size: 0.8rem; color: var(--text-muted);">
                Source: <strong>{{ $token->provider_name ?: $app->effective_provider }}</strong> ·
                <span class="mono">{{ $app->package_name }}</span>
            </div>
        </div>

        <div style="margin-top: 22px; font-size: 0.84rem;">
            <a href="{{ route('app.show', $app->package_name) }}" style="color: var(--text-muted); text-decoration: underline;">← Back to App Details &amp; Screenshots</a>
        </div>

        <details style="margin-top: 18px; text-align: left; border-top: 1px solid var(--border); padding-top: 14px; font-size: 0.84rem; color: var(--text-muted);">
            <summary style="cursor: pointer; font-weight: 700; color: var(--text);">How to install an APK or .apks Split Bundle?</summary>
            <div style="margin-top: 8px; line-height: 1.65;">
                For standard <strong>.apk</strong> files, tap the downloaded file and allow <em>Install unknown apps</em> for your browser.
                For modern <strong>.apks / .xapk bundles</strong>, use our dedicated
                <a href="{{ route('installer.show') }}" style="color: var(--primary); font-weight: 700;">Bundle APK Installer →</a>
            </div>
        </details>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.onTurnstileSolved = function () {
        const btn = document.getElementById('direct-download-btn');
        if (btn) {
            btn.disabled = false;
            const sp = btn.querySelector('span');
            if (sp) sp.textContent = 'Download APK Now @if($app->file_size_human)({{ $app->file_size_human }})@endif';
        }
    };
    window.onTurnstileExpired = function () {
        const btn = document.getElementById('direct-download-btn');
        if (btn) {
            btn.disabled = true;
            const sp = btn.querySelector('span');
            if (sp) sp.textContent = 'Complete Check to Download';
        }
    };

    (function () {
        let remaining = {{ (int) $remaining }};
        const total = {{ (int) max(1, $totalWait) }};
        const autoStart = {{ $autoStart ? 'true' : 'false' }};
        const statusUrl = @json(route('download.status', $token->token));
        const downloadUrl = @json(route('download.execute', $token->token));
        const circumference = 326.73;

        const valEl = document.getElementById('countdown-value');
        const inlineEl = document.getElementById('wait-inline');
        const ringEl = document.getElementById('progress-ring');
        const stepVerify = document.getElementById('step-verify');
        const stepReady = document.getElementById('step-ready');
        const statusMsg = document.getElementById('status-message');
        const adWait = document.getElementById('ad-wait-notice');
        const postAd = document.getElementById('post-countdown-ad');
        const readyBox = document.getElementById('download-ready-box');

        function updateVisual(sec) {
            valEl.textContent = sec;
            if (inlineEl) inlineEl.textContent = sec;
            const offset = circumference * (1 - sec / total);
            ringEl.style.strokeDashoffset = Math.max(0, Math.min(circumference, offset));
            if (sec <= Math.ceil(total / 2)) {
                stepVerify.classList.add('done');
            }
        }

        function unlockDownload() {
            updateVisual(0);
            stepVerify.classList.add('done');
            stepReady.classList.add('done');
            statusMsg.textContent = @json($turnstileEnabled ? 'Countdown complete! Complete the Cloudflare check below to start downloading.' : 'Ready! Your direct APK download link is unlocked below.');
            if (adWait) adWait.classList.add('hidden');
            if (postAd) postAd.classList.remove('hidden');
            if (readyBox) readyBox.classList.remove('hidden');

            if (autoStart) {
                setTimeout(() => { window.location.href = downloadUrl; }, 600);
            }
        }

        updateVisual(remaining);

        if (remaining <= 0) {
            unlockDownload();
            return;
        }

        const timer = setInterval(async () => {
            remaining = Math.max(0, remaining - 1);
            updateVisual(remaining);

            if (remaining <= 0) {
                clearInterval(timer);
                try {
                    const res = await fetch(statusUrl);
                    const data = await res.json();
                    if (data.ready) {
                        unlockDownload();
                    } else if (data.remaining > 0) {
                        setTimeout(unlockDownload, data.remaining * 1000);
                    }
                } catch (_) {
                    unlockDownload();
                }
            }
        }, 1000);
    })();
</script>
@endpush
