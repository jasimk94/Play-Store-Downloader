@extends('layouts.app')

@section('title', 'Maintenance - ' . ($siteSettings['site_name'] ?? 'APKFlow'))

@section('content')
<div class="container container-narrow" style="padding: 60px 20px;">
    <div class="card" style="text-align: center; padding: 48px 28px;">
        <h1 style="margin: 0 0 12px; font-size: 1.8rem;">We'll be right back</h1>
        <p style="margin: 0; color: var(--text-muted);">{{ $siteSettings['maintenance_message'] ?? 'Site is temporarily under maintenance.' }}</p>
    </div>
</div>
@endsection
