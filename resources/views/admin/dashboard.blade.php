@extends('admin.layout')

@section('title', 'Dashboard')
@section('heading', 'Overview Dashboard')

@section('content')
<div class="kpi-grid-5">
    <div class="kpi-card">
        <div class="kpi-label">Indexed Apps</div>
        <div class="kpi-val">{{ number_format($stats['apps_total']) }}</div>
        <div class="kpi-sub">{{ $stats['overrides_count'] }} manual overrides</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Searches</div>
        <div class="kpi-val">{{ number_format($stats['searches_total']) }}</div>
        <div class="kpi-sub">All-time lookups</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Downloads</div>
        <div class="kpi-val">{{ number_format($stats['downloads_total']) }}</div>
        <div class="kpi-sub">{{ $stats['downloads_today'] }} today</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Active Ad Slots</div>
        <div class="kpi-val">{{ $stats['active_ads'] }}/{{ $stats['total_ads'] }}</div>
        <div class="kpi-sub">Countdown: {{ $stats['countdown_seconds'] }}s</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Open Reports</div>
        <div class="kpi-val" style="color: {{ ($stats['open_reports'] ?? 0) > 0 ? 'var(--warning)' : 'var(--primary)' }};">{{ $stats['open_reports'] ?? 0 }}</div>
        <div class="kpi-sub"><a href="{{ route('admin.reports') }}" style="color:var(--primary);font-weight:700;">Review inbox →</a></div>
    </div>
</div>

{{-- Quick Actions Strip --}}
<div class="quick-actions">
    <a href="{{ route('admin.settings', 'downloader') }}" class="quick-action-btn">⚡ Engine &amp; API Mode</a>
    <a href="{{ route('admin.settings', 'security') }}" class="quick-action-btn">🛡️ Cloudflare Turnstile</a>
    <a href="{{ route('admin.ads') }}" class="quick-action-btn">📢 Manage Ads</a>
    <a href="{{ route('admin.settings', 'seo') }}" class="quick-action-btn">🔍 SEO &amp; Meta</a>
    <a href="{{ route('admin.pages') }}" class="quick-action-btn">📄 Footer &amp; Legal Pages</a>
    <a href="{{ route('admin.export.apps') }}" class="quick-action-btn">⬇ Export Apps CSV</a>
</div>

<div class="card" style="margin-bottom: 22px;">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;">
        <div>
            <h2 style="margin:0;font-size:1.1rem;font-weight:800;">Engine &amp; Repository Health</h2>
            <p style="margin:2px 0 0;font-size:0.84rem;color:var(--text-muted);">
                Active mode: <strong class="mono">{{ $engineHealth['mode'] }}</strong>
            </p>
        </div>
        <a href="{{ route('admin.settings', 'downloader') }}" class="btn btn-primary btn-sm">Configure Engine / Test App</a>
    </div>

    <div class="spec-grid">
        <div class="spec-box">
            <div class="spec-label">Own Engine (apkeep CLI)</div>
            <div class="spec-val">
                @if($engineHealth['apkeep_found'] && $engineHealth['google_creds_configured'])
                    <span class="badge">Ready (Direct Play Store)</span>
                @elseif($engineHealth['apkeep_found'])
                    <span class="badge badge-warn">Needs Google Token</span>
                @else
                    <span class="badge badge-muted">Not Installed on Host</span>
                @endif
            </div>
        </div>
        <div class="spec-box">
            <div class="spec-label">Split APK Auto-Bundle</div>
            <div class="spec-val">
                <span class="badge {{ $engineHealth['zip_extension_ready'] ? '' : 'badge-warn' }}">
                    {{ $engineHealth['zip_extension_ready'] ? 'ext-zip Ready' : 'Missing ext-zip' }}
                </span>
            </div>
        </div>
        <div class="spec-box">
            <div class="spec-label">Own Local Bridge (:8085)</div>
            <div class="spec-val">
                <span class="badge {{ $engineHealth['bridge_online'] ? '' : 'badge-muted' }}">
                    {{ $engineHealth['bridge_online'] ? 'Online' : 'Offline' }}
                </span>
            </div>
        </div>
        <div class="spec-box">
            <div class="spec-label">External Custom API</div>
            <div class="spec-val">
                <span class="badge {{ $engineHealth['custom_api_enabled'] ? '' : 'badge-muted' }}">
                    {{ $engineHealth['custom_api_enabled'] ? 'Enabled' : 'Disabled' }}
                </span>
            </div>
        </div>
        <div class="spec-box">
            <div class="spec-label">Direct CDN Fallbacks</div>
            <div class="spec-val">
                <span class="badge">Aptoide: {{ $engineHealth['aptoide_enabled'] ? 'ON' : 'OFF' }}</span>
                <span class="badge badge-muted" style="margin-left:4px;">F-Droid: {{ $engineHealth['fdroid_enabled'] ? 'ON' : 'OFF' }}</span>
            </div>
        </div>
        <div class="spec-box">
            <div class="spec-label">Local APK Cache</div>
            <div class="spec-val">{{ $engineHealth['local_cache_count'] }} file(s)</div>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="table-wrap">
        <div style="padding:14px 16px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
            <strong>Top Searched Apps</strong>
            <a href="{{ route('admin.apps') }}" style="font-size:0.8rem;color:var(--primary);font-weight:700;">Manage All →</a>
        </div>
        <table class="data-table">
            <thead>
                <tr><th>App</th><th>Provider</th><th>Searches</th><th>DL</th></tr>
            </thead>
            <tbody>
                @forelse($topApps as $app)
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                @if($app->icon_url)
                                    <img src="{{ $app->icon_url }}" alt="" style="width:30px;height:30px;border-radius:8px;object-fit:cover;">
                                @endif
                                <div>
                                    <strong>{{ $app->name }}</strong>
                                    <div class="mono" style="color:var(--text-muted);font-size:0.72rem;">{{ $app->package_name }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-muted">{{ $app->effective_provider }}</span></td>
                        <td style="font-weight:700;">{{ $app->search_count }}</td>
                        <td style="font-weight:700;">{{ $app->download_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="color:var(--text-muted);">No apps indexed yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="table-wrap">
        <div style="padding:14px 16px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
            <strong>Recent Download Activity</strong>
            <a href="{{ route('admin.logs') }}" style="font-size:0.8rem;color:var(--primary);font-weight:700;">All Logs →</a>
        </div>
        <table class="data-table">
            <thead>
                <tr><th>Package</th><th>Status</th><th>Time</th></tr>
            </thead>
            <tbody>
                @forelse($recentLogs as $log)
                    <tr>
                        <td class="mono">{{ $log->package_name }}</td>
                        <td>
                            @if($log->status === 'downloaded')
                                <span class="badge">downloaded</span>
                            @elseif($log->status === 'failed')
                                <span class="badge badge-warn">failed</span>
                            @else
                                <span class="badge badge-muted">{{ $log->status }}</span>
                            @endif
                        </td>
                        <td style="font-size:0.78rem;color:var(--text-muted);">{{ $log->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="color:var(--text-muted);">No download activity yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
