@php
    $slot = $activeAdSlots[$key] ?? null;
    $globalAdsOn = ($siteSettings['ads_enabled'] ?? '1') === '1';
@endphp

@if($globalAdsOn && $slot && !empty($slot['code']))
    <div class="ad-wrapper {{ $class ?? '' }}" data-ad-slot="{{ $key }}">
        {!! $slot['code'] !!}
    </div>
@endif
