@extends('layouts.app')

@php
    $siteName = $siteSettings['site_name'] ?? 'APKFlow';
    $title = $siteSettings['installer_title'] ?? "$siteName Bundle Installer (.apks / .xapk)";
    $subtitle = $siteSettings['installer_subtitle'] ?? 'Install Split APKs, App Bundles (.apks / .xapk), and standard .apk files cleanly on Android.';
    $version = $siteSettings['installer_version'] ?? '1.0.0';
    $sizeLabel = $siteSettings['installer_size_label'] ?? '';
    $minAndroid = $siteSettings['installer_min_android'] ?? 'Android 6.0+';
    $sha256 = $siteSettings['installer_sha256'] ?? '';
    $changelog = $siteSettings['installer_changelog'] ?? '';
    $dlCount = (int) ($siteSettings['installer_download_count'] ?? 0);
@endphp

@section('title', "{$title} - Download Free | {$siteName}")
@section('meta_description', $subtitle)

@section('content')
<div class="container" style="padding: 18px 20px 52px;">
    <nav style="margin-bottom: 16px; font-size: 0.84rem; color: var(--text-muted); display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
        <a href="{{ route('home') }}" style="color: var(--primary); font-weight: 700;">Home</a>
        <span>/</span>
        <span style="color: var(--text); font-weight: 600;">Bundle APK Installer</span>
    </nav>

    {{-- Hero Card --}}
    <div class="card app-hero-card" style="padding: clamp(22px, 3.5vw, 34px);">
        <div class="app-hero-left">
            <div class="app-icon app-icon-xl" style="background: var(--primary); color: #fff; border: none;">
                <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
            </div>
            <div style="min-width:0;flex:1;">
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:6px;">
                    <h1 class="app-title">{{ $title }}</h1>
                    <span class="badge">v{{ $version }}</span>
                </div>
                <p style="margin:0;color:var(--text-muted);font-size:0.95rem;max-width:560px;">{{ $subtitle }}</p>
            </div>
        </div>

        <div class="app-cta-wrap" style="display:flex;flex-direction:column;gap:8px;min-width:220px;">
            @if($isAvailable)
                <a href="{{ route('installer.download') }}" class="btn btn-primary btn-lg">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    <span>Download Installer @if($sizeLabel)({{ $sizeLabel }})@endif</span>
                </a>
                <div style="font-size:0.78rem;color:var(--text-muted);text-align:center;">
                    Direct official download · {{ number_format($dlCount) }} downloads
                </div>
            @else
                <button type="button" class="btn btn-outline btn-lg" disabled>Installer Upload Pending</button>
                <div style="font-size:0.78rem;color:var(--warning);text-align:center;">
                    Upload your .apk or set direct link in Admin → APK Installer
                </div>
            @endif
        </div>
    </div>

    {{-- Quick Specs Strip --}}
    <div class="stats-strip" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
        <div class="stat-tile">
            <div class="stat-tile-val">v{{ $version }}</div>
            <div class="stat-tile-lbl">Version</div>
        </div>
        <div class="stat-tile">
            <div class="stat-tile-val">{{ $sizeLabel ?: 'Lightweight' }}</div>
            <div class="stat-tile-lbl">File Size</div>
        </div>
        <div class="stat-tile">
            <div class="stat-tile-val">{{ $minAndroid }}</div>
            <div class="stat-tile-lbl">Compatibility</div>
        </div>
        <div class="stat-tile">
            <div class="stat-tile-val">{{ number_format($dlCount) }}</div>
            <div class="stat-tile-lbl">Downloads</div>
        </div>
    </div>

    @include('components.ad-slot', ['key' => 'app_detail_inline'])

    {{-- Visual Showcase + 3 Steps --}}
    <section style="margin-top: 24px;">
        <div class="installer-promo" style="margin-bottom: 22px;">
            <div>
                <img src="{{ asset('images/installer-banner.jpg') }}" alt="{{ $title }}" class="installer-promo-img">
            </div>
            <div style="display:flex;flex-direction:column;gap:10px;">
                <h2 style="margin:0;font-size:1.3rem;font-weight:800;">Why Use Our Bundle Installer?</h2>
                <p style="margin:0;color:var(--text-muted);font-size:0.93rem;line-height:1.7;">
                    Modern Play Store apps ship as multiple Split APK modules (<span class="mono">.apks</span> / <span class="mono">.xapk</span>). Standard Android package installers only open single <span class="mono">.apk</span> files — our lightweight installer merges and installs every module cleanly in one tap.
                </p>
                @if($isAvailable)
                    <div style="padding-top:4px;">
                        <a href="{{ route('installer.download') }}" class="btn btn-primary btn-sm">Download v{{ $version }} Now</a>
                    </div>
                @endif
            </div>
        </div>

        <h2 style="margin: 0 0 14px; font-size: 1.25rem; font-weight: 800;">How to Install .apks / .xapk Bundles</h2>
        <div class="grid-3">
            <div class="step-card-pro">
                <span class="step-pill-num icon-emerald">Step 01</span>
                <div class="icon-box icon-emerald">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                </div>
                <h3>Install Our Installer</h3>
                <p>Download and install <strong>{{ $title }}</strong> once on your Android device.</p>
            </div>
            <div class="step-card-pro">
                <span class="step-pill-num icon-sky">Step 02</span>
                <div class="icon-box icon-sky">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                </div>
                <h3>Download Any App Bundle</h3>
                <p>Use our <a href="{{ route('home') }}" style="color:var(--primary);font-weight:700;">APK Downloader</a> to save any <span class="mono">.apks</span>, <span class="mono">.xapk</span>, or <span class="mono">.apk</span> file.</p>
            </div>
            <div class="step-card-pro">
                <span class="step-pill-num icon-amber">Step 03</span>
                <div class="icon-box icon-amber">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <h3>Pick &amp; Install in One Tap</h3>
                <p>Open the installer, select your downloaded bundle file, and tap <strong>Install</strong>.</p>
            </div>
        </div>
    </section>

    {{-- Features + Changelog & Checksum --}}
    <div class="grid-2" style="margin-top: 22px;">
        <div class="card">
            <h2 style="margin:0 0 14px;font-size:1.15rem;font-weight:800;">Installer Features</h2>
            <ul class="safety-list">
                @forelse($features as $feat)
                    <li><span class="safety-check">✓</span><span>{{ $feat }}</span></li>
                @empty
                    <li><span class="safety-check">✓</span><span>Full Split APK (.apks / .xapk) installation support</span></li>
                @endforelse
            </ul>
        </div>

        <div class="card" style="display:flex;flex-direction:column;gap:16px;">
            <div>
                <h2 style="margin:0 0 8px;font-size:1.15rem;font-weight:800;">Release Notes (v{{ $version }})</h2>
                <p style="white-space:pre-line;line-height:1.7;">{{ $changelog ?: 'Stable release.' }}</p>
            </div>

            @if($sha256)
                <div class="spec-box">
                    <div class="spec-label">SHA-256 Checksum</div>
                    <div class="spec-val mono" style="font-size:0.75rem;word-break:break-all;">{{ $sha256 }}</div>
                </div>
            @endif

            <div style="font-size:0.82rem;color:var(--text-muted);">
                Source: <strong>{{ $sourceMode === 'uploaded_file' && $hasUploadedFile ? 'Hosted Directly on Our Server' : ($hasExternalUrl ? 'Official External Mirror' : 'Pending Admin Upload') }}</strong>
            </div>
        </div>
    </div>
</div>
@endsection
