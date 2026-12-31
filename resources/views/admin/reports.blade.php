@extends('admin.layout')

@section('title', 'Reports Inbox')
@section('heading', 'Broken Link & DMCA Reports')

@section('content')
<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px;">
    @foreach(['all' => 'All', 'open' => 'Open', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'] as $key => $label)
        <a href="{{ route('admin.reports', ['status' => $key]) }}" class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-outline' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Time</th>
                <th>Package</th>
                <th>Reason &amp; Note</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reports as $rep)
                <tr>
                    <td style="font-size:0.78rem;color:var(--text-muted);white-space:nowrap;">{{ $rep->created_at->diffForHumans() }}</td>
                    <td>
                        <div class="mono"><strong>{{ $rep->package_name }}</strong></div>
                        @if($rep->app)
                            <a href="{{ route('app.show', $rep->package_name) }}" target="_blank" style="font-size:0.76rem;color:var(--primary);">Open App ↗</a>
                        @endif
                    </td>
                    <td style="max-width:340px;">
                        <span class="badge {{ $rep->reason === 'dmca' ? 'badge-warn' : 'badge-muted' }}">{{ str_replace('_', ' ', $rep->reason) }}</span>
                        @if($rep->message)
                            <div style="font-size:0.84rem;color:var(--text-muted);margin-top:6px;">{{ $rep->message }}</div>
                        @endif
                    </td>
                    <td>
                        @if($rep->status === 'open')
                            <span class="badge badge-warn">open</span>
                        @elseif($rep->status === 'resolved')
                            <span class="badge">resolved</span>
                        @else
                            <span class="badge badge-muted">dismissed</span>
                        @endif
                    </td>
                    <td style="white-space:nowrap;">
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <form action="{{ route('admin.reports.update', $rep) }}" method="POST">
                                @csrf @method('PUT')
                                <input type="hidden" name="status" value="resolved">
                                <button type="submit" class="btn btn-primary btn-sm" style="padding:5px 9px;font-size:0.76rem;">Resolve</button>
                            </form>
                            <form action="{{ route('admin.reports.update', $rep) }}" method="POST">
                                @csrf @method('PUT')
                                <input type="hidden" name="status" value="dismissed">
                                <button type="submit" class="btn btn-outline btn-sm" style="padding:5px 9px;font-size:0.76rem;">Dismiss</button>
                            </form>
                            <form action="{{ route('admin.reports.delete', $rep) }}" method="POST" onsubmit="return confirm('Delete report?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm" style="padding:5px 9px;font-size:0.76rem;">Del</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="color:var(--text-muted);">No reports found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top:16px;">{{ $reports->links() }}</div>
@endsection
