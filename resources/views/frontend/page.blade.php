@extends('layouts.app')

@section('title', $page->meta_title ?: $page->title . ' - ' . ($siteSettings['site_name'] ?? 'APKFlow'))
@section('meta_description', $page->meta_description ?: Str::limit(strip_tags($page->content), 155))

@section('content')
<div class="container" style="padding: 18px 20px 52px;">
    <nav style="margin-bottom: 16px; font-size: 0.84rem; color: var(--text-muted); display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
        <a href="{{ route('home') }}" style="color: var(--primary); font-weight: 700;">Home</a>
        <span>/</span>
        <span style="color: var(--text); font-weight: 600;">{{ $page->title }}</span>
    </nav>

    <div class="page-hero-banner">
        <div style="display:flex;align-items:center;gap:14px;">
            <div class="icon-box icon-emerald" style="margin-bottom:0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </div>
            <div>
                <h1 style="margin: 0; font-size: clamp(1.45rem, 3vw, 2rem); font-weight: 800; letter-spacing: -0.025em;">{{ $page->title }}</h1>
                <div style="font-size:0.83rem;color:var(--text-muted);margin-top:2px;">{{ $siteSettings['site_name'] ?? 'APKFlow' }} Official Information</div>
            </div>
        </div>
        <span class="badge">Updated {{ $page->updated_at->format('M d, Y') }}</span>
    </div>

    <div class="page-layout-grid">
        <article class="card prose" style="padding: clamp(20px, 3.5vw, 36px);">
            {!! $page->content !!}

            @if($page->slug === 'contact' && !empty($siteSettings['contact_email']))
                <div class="spec-box" style="margin-top:24px;">
                    <div class="spec-label">Official Support Email</div>
                    <div class="spec-val"><a href="mailto:{{ $siteSettings['contact_email'] }}" style="color:var(--primary);">{{ $siteSettings['contact_email'] }}</a></div>
                </div>
            @endif
        </article>

        <aside class="page-sidebar-sticky">
            <div class="card" style="padding: 18px;">
                <div style="font-size:0.76rem;font-weight:800;text-transform:uppercase;letter-spacing:0.06em;color:var(--text-muted);margin-bottom:10px;">Help &amp; Legal Pages</div>
                <nav class="page-side-nav">
                    @foreach($footerPages as $fp)
                        <a href="{{ route('page.show', $fp->slug) }}" class="{{ $fp->id === $page->id ? 'active' : '' }}">{{ $fp->title }}</a>
                    @endforeach
                </nav>
            </div>

            <div class="card" style="padding: 18px; margin-top: 14px; background: linear-gradient(135deg, rgba(5,150,105,0.09) 0%, rgba(14,165,233,0.08) 100%);">
                <div style="font-weight:800;font-size:0.95rem;margin-bottom:4px;">Need an Android App?</div>
                <p style="font-size:0.83rem;margin-bottom:12px;">Paste any Google Play link or package name on our homepage.</p>
                <a href="{{ route('home') }}" class="btn btn-primary btn-sm" style="width:100%;">Go to Downloader</a>
            </div>
        </aside>
    </div>
</div>
@endsection
