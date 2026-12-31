@extends('admin.layout')

@section('title', 'APK Installer Page')
@section('heading', 'Dedicated Bundle APK Installer Page (/apk-installer)')

@section('content')
<div class="card" style="margin-bottom:18px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;background:#f0fdf4;border-color:#bbf7d0;">
    <div>
        <div style="font-weight:800;font-size:1rem;color:#14532d;">Your Dedicated Installer Page</div>
        <div style="font-size:0.85rem;color:#166534;">
            Upload your own <span class="mono">.apk</span> file OR paste your own direct download URL (GitHub Release, CDN, R2, etc.).
            Total Downloads: <strong>{{ number_format((int) ($settings['installer_download_count'] ?? 0)) }}</strong>
        </div>
    </div>
    <a href="{{ route('installer.show') }}" target="_blank" class="btn btn-primary btn-sm">Open /apk-installer ↗</a>
</div>

<form action="{{ route('admin.installer.update') }}" method="POST" enctype="multipart/form-data" class="card" style="display:flex;flex-direction:column;gap:18px;">
    @csrf

    <label class="switch-row">
        <input type="checkbox" name="installer_enabled" value="1" {{ ($settings['installer_enabled'] ?? '1') === '1' ? 'checked' : '' }}>
        <span>Enable Dedicated /apk-installer Page &amp; Navigation Links</span>
    </label>

    <div class="grid-2">
        <div class="field">
            <label>Installer Title</label>
            <input type="text" name="installer_title" value="{{ $settings['installer_title'] ?? '' }}" class="control" required>
        </div>
        <div class="field">
            <label>Version Name</label>
            <input type="text" name="installer_version" value="{{ $settings['installer_version'] ?? '1.0.0' }}" class="control" required>
        </div>
        <div class="field">
            <label>Minimum Android Version</label>
            <input type="text" name="installer_min_android" value="{{ $settings['installer_min_android'] ?? 'Android 6.0+' }}" class="control">
        </div>
        <div class="field">
            <label>File Size Label (auto-filled on upload)</label>
            <input type="text" name="installer_size_label" value="{{ $settings['installer_size_label'] ?? '' }}" class="control" placeholder="e.g. 4.8 MB">
        </div>
    </div>

    <div class="field">
        <label>Short Description / Subtitle</label>
        <textarea name="installer_subtitle" rows="2" class="control">{{ $settings['installer_subtitle'] ?? '' }}</textarea>
    </div>

    <div class="card" style="background:var(--bg);padding:18px;display:flex;flex-direction:column;gap:14px;">
        <div style="font-weight:800;font-size:0.96rem;">Installer File or Direct Link</div>

        <div class="field" style="max-width:360px;">
            <label>Active Delivery Source</label>
            <select name="installer_source_mode" class="control">
                <option value="uploaded_file" {{ ($settings['installer_source_mode'] ?? 'external_url') === 'uploaded_file' ? 'selected' : '' }}>Serve Uploaded APK File From This Server</option>
                <option value="external_url" {{ ($settings['installer_source_mode'] ?? 'external_url') === 'external_url' ? 'selected' : '' }}>Redirect to My External Download URL</option>
            </select>
        </div>

        <div class="field">
            <label>Option A: Upload Your Own Installer APK (.apk / .xapk / .apks)</label>
            <input type="file" name="installer_apk" class="control" accept=".apk,.xapk,.apks">
            @if($hasUploadedFile)
                <div style="margin-top:8px;display:flex;flex-wrap:wrap;align-items:center;gap:10px;font-size:0.82rem;">
                    <span class="badge">✓ File uploaded: {{ $settings['installer_uploaded_path'] }} ({{ $settings['installer_size_label'] }})</span>
                </div>
            @endif
        </div>

        <div class="field">
            <label>Option B: Paste Your Own Direct Download Link</label>
            <input type="url" name="installer_file_url" value="{{ $settings['installer_file_url'] ?? '' }}" class="control mono" placeholder="https://github.com/you/installer/releases/download/v1.0/installer.apk">
        </div>

        <div class="field">
            <label>SHA-256 Checksum (auto-computed when uploaded)</label>
            <input type="text" name="installer_sha256" value="{{ $settings['installer_sha256'] ?? '' }}" class="control mono" placeholder="Optional SHA-256 hash">
        </div>
    </div>

    <div class="field">
        <label>Key Features (one feature per line)</label>
        <textarea name="installer_features" rows="5" class="control">{{ $settings['installer_features'] ?? '' }}</textarea>
    </div>

    <div class="field">
        <label>Release Notes / Changelog</label>
        <textarea name="installer_changelog" rows="3" class="control">{{ $settings['installer_changelog'] ?? '' }}</textarea>
    </div>

    <div>
        <button type="submit" class="btn btn-primary">Save APK Installer Page</button>
    </div>
</form>

@if($hasUploadedFile)
    <form action="{{ route('admin.installer.delete_file') }}" method="POST" style="margin-top:12px;" onsubmit="return confirm('Delete uploaded installer file?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger btn-sm">Remove Uploaded APK File</button>
    </form>
@endif
@endsection
