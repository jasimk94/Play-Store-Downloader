@extends('admin.layout')

@section('title', 'Apps & Overrides')
@section('heading', 'Apps, Recent Searches & Direct Link Overrides')

@section('content')
<form action="{{ route('admin.apps.store') }}" method="POST" class="card" style="margin-bottom:20px;">
    @csrf
    <h2 style="margin:0 0 12px;font-size:1.05rem;">Add / Sync App or Pin Direct Download Override</h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:12px;">
        <div class="field">
            <label>Play Store URL or Package Name *</label>
            <input type="text" name="package_name" class="control" placeholder="com.whatsapp or Play Store URL" required>
        </div>
        <div class="field">
            <label>Display Name (optional)</label>
            <input type="text" name="name" class="control" placeholder="Auto-fetched if blank">
        </div>
        <div class="field" style="grid-column: span 2;">
            <label>Manual Direct APK Override URL (optional — bypasses providers)</label>
            <input type="url" name="manual_override_url" class="control" placeholder="https://example.com/app-latest.apk">
        </div>
    </div>
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-top:12px;">
        <div style="display:flex;gap:18px;">
            <label class="switch-row"><input type="checkbox" name="is_featured" value="1"> Featured</label>
            <label class="switch-row"><input type="checkbox" name="is_hidden" value="1"> Hidden from site</label>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Sync &amp; Save App</button>
    </div>
</form>

<div style="margin-bottom:14px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
    <form method="GET" style="display:flex;gap:8px;flex:1;max-width:440px;">
        <input type="text" name="q" value="{{ $q }}" class="control" placeholder="Search by app name, package, or developer...">
        <button type="submit" class="btn btn-outline btn-sm">Search</button>
    </form>
    <a href="{{ route('admin.export.apps') }}" class="btn btn-outline btn-sm">Export Apps CSV</a>
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>App / Package</th>
                <th>Edit Override &amp; Status</th>
                <th>Stats</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($apps as $app)
                <tr>
                    <td style="min-width:210px;">
                        <strong>{{ $app->name }}</strong>
                        <div class="mono" style="font-size:0.74rem;color:var(--text-muted);">{{ $app->package_name }}</div>
                        <div style="margin-top:6px;display:flex;flex-wrap:wrap;gap:4px;">
                            <span class="badge badge-muted">{{ $app->effective_provider }}</span>
                            @if($app->is_hidden)<span class="badge badge-warn">Hidden</span>@endif
                        </div>
                    </td>
                    <td style="min-width:290px;">
                        <form action="{{ route('admin.apps.update', $app->id) }}" method="POST" style="display:flex;flex-direction:column;gap:6px;">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $app->name }}" class="control" style="padding:6px 8px;font-size:0.8rem;" placeholder="Name">
                            <input type="url" name="manual_override_url" value="{{ $app->manual_override_url }}" class="control mono" style="padding:6px 8px;font-size:0.76rem;" placeholder="Optional direct .apk override URL">
                            <div style="display:flex;gap:8px;">
                                <input type="text" name="version_name" value="{{ $app->version_name }}" class="control" style="padding:5px 8px;font-size:0.78rem;" placeholder="Version">
                                <input type="text" name="file_size_human" value="{{ $app->file_size_human }}" class="control" style="padding:5px 8px;font-size:0.78rem;" placeholder="Size">
                            </div>
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                                <div style="display:flex;gap:12px;font-size:0.78rem;">
                                    <label class="switch-row" style="font-size:0.78rem;"><input type="checkbox" name="is_featured" value="1" {{ $app->is_featured ? 'checked' : '' }} style="width:14px;height:14px;"> Feat.</label>
                                    <label class="switch-row" style="font-size:0.78rem;"><input type="checkbox" name="is_hidden" value="1" {{ $app->is_hidden ? 'checked' : '' }} style="width:14px;height:14px;"> Hide</label>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm" style="padding:5px 10px;font-size:0.76rem;">Save</button>
                            </div>
                        </form>
                    </td>
                    <td style="font-size:0.8rem;white-space:nowrap;">
                        <div>Searches: <strong>{{ $app->search_count }}</strong></div>
                        <div>Downloads: <strong>{{ $app->download_count }}</strong></div>
                    </td>
                    <td style="white-space:nowrap;">
                        <div style="display:flex;flex-direction:column;gap:6px;">
                            <a href="{{ route('app.show', $app->package_name) }}" target="_blank" class="btn btn-outline btn-sm" style="padding:5px 10px;font-size:0.76rem;">View</a>
                            <form action="{{ route('admin.apps.refresh', $app->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-outline btn-sm" style="width:100%;padding:5px 10px;font-size:0.76rem;">Refresh</button>
                            </form>
                            <form action="{{ route('admin.apps.delete', $app->id) }}" method="POST" onsubmit="return confirm('Delete this app?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm" style="width:100%;padding:5px 10px;font-size:0.76rem;">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" style="color:var(--text-muted);">No apps found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top:16px;">{{ $apps->links() }}</div>
@endsection
