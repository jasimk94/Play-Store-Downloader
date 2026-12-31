@extends('admin.layout')

@section('title', 'Ads Manager')
@section('heading', 'Ads Manager (A-Z Placements)')

@section('content')
<form action="{{ route('admin.ads.global') }}" method="POST" class="card" style="margin-bottom:20px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;">
    @csrf
    <div style="display:flex;flex-wrap:wrap;gap:20px;">
        <label class="switch-row">
            <input type="checkbox" name="ads_enabled" value="1" {{ $adsEnabled ? 'checked' : '' }}>
            <span>Master Ads Switch (Turn all ads ON/OFF)</span>
        </label>
        <label class="switch-row">
            <input type="checkbox" name="show_ad_placeholders" value="1" {{ $showPlaceholders ? 'checked' : '' }}>
            <span>Allow demo preview boxes</span>
        </label>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Update Global Ads</button>
</form>

<div style="display:flex;flex-direction:column;gap:16px;">
    @foreach($slots as $slot)
        <form action="{{ route('admin.ads.update', $slot) }}" method="POST" class="card">
            @csrf
            @method('PUT')
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:12px;">
                <div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <strong style="font-size:1rem;">{{ $slot->name }}</strong>
                        <span class="badge {{ $slot->is_active ? '' : 'badge-muted' }}">{{ $slot->is_active ? 'Active' : 'Paused' }}</span>
                        @if($slot->slot_key === 'processing_after_timer')
                            <span class="badge badge-warn">Post-10s Slot</span>
                        @endif
                    </div>
                    <div style="font-size:0.82rem;color:var(--text-muted);margin-top:2px;">{{ $slot->placement_description }} (<span class="mono">{{ $slot->slot_key }}</span>)</div>
                </div>

                <label class="switch-row">
                    <input type="checkbox" name="is_active" value="1" {{ $slot->is_active ? 'checked' : '' }}>
                    <span>Enabled</span>
                </label>
            </div>

            <div class="field" style="margin-bottom:12px;">
                <label>Ad Code (Google AdSense, Adsterra, Monetag, or Custom HTML/JS)</label>
                <textarea name="code" rows="4" class="control mono" placeholder="Paste your ad script or banner HTML here...">{{ $slot->code }}</textarea>
            </div>

            <div style="display:flex;flex-wrap:wrap;align-items:end;gap:12px;">
                <div class="field" style="width:180px;">
                    <label>Device Target</label>
                    <select name="device_target" class="control">
                        <option value="all" {{ $slot->device_target === 'all' ? 'selected' : '' }}>All Devices</option>
                        <option value="desktop" {{ $slot->device_target === 'desktop' ? 'selected' : '' }}>Desktop Only</option>
                        <option value="mobile" {{ $slot->device_target === 'mobile' ? 'selected' : '' }}>Mobile Only</option>
                    </select>
                </div>
                <div class="field" style="width:170px;">
                    <label>Delay (seconds)</label>
                    <input type="number" name="display_delay_seconds" value="{{ $slot->display_delay_seconds }}" min="0" max="120" class="control">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Save Slot</button>
            </div>
        </form>
    @endforeach
</div>
@endsection
