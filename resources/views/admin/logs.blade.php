@extends('admin.layout')

@section('title', 'Download Logs')
@section('heading', 'Download & Resolution Logs')

@section('content')
<div style="display:flex;justify-content:flex-end;margin-bottom:12px;">
    <a href="{{ route('admin.export.logs') }}" class="btn btn-outline btn-sm">Export Logs CSV</a>
</div>
<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Time</th>
                <th>Package</th>
                <th>Source Provider</th>
                <th>Device / Arch</th>
                <th>Status</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td style="font-size:0.78rem;color:var(--text-muted);white-space:nowrap;">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                    <td class="mono">{{ $log->package_name }}</td>
                    <td>{{ $log->source_provider ?: '-' }}</td>
                    <td style="font-size:0.8rem;">{{ $log->device_type ?: '-' }} · {{ $log->arch ?: '-' }}</td>
                    <td>
                        @if($log->status === 'downloaded')
                            <span class="badge">downloaded</span>
                        @elseif($log->status === 'failed')
                            <span class="badge badge-warn">failed</span>
                        @else
                            <span class="badge badge-muted">{{ $log->status }}</span>
                        @endif
                    </td>
                    <td class="mono" style="font-size:0.76rem;color:var(--text-muted);">{{ $log->ip_address ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="color:var(--text-muted);">No logs recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top:16px;">{{ $logs->links() }}</div>
@endsection
