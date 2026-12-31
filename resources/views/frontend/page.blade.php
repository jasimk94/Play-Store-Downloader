@extends('layouts.app')

@section('title', $page->meta_title ?: $page->title . ' - ' . ($siteSettings['site_name'] ?? 'APKFlow'))
@section('meta_description', $page->meta_description ?: Str::limit(strip_tags($page->content), 155))

@section('content')
<div class="container" style="padding: 20px 20px 48px;">
    <nav style="margin-bottom: 16px; font-size: 0.84rem; color: var(--text-muted); display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
        <a href="{{ route('home') }}" style="color: var(--primary); font-weight: 700;">Home</a>
        <span>/</span>
        <span style="color: var(--text); font-weight: 600;">{{ $page->title }}</span>
    </nav>

    <div class="page-layout-grid">
        <article class="card prose" style="padding: clamp(22px, 3.5vw, 38px);">
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding-bottom:16px;margin-bottom:20px;border-bottom:1px solid var(--border);">
                <h1 style="margin: 0; font-size: clamp(1.5rem, 3vw, 2rem); font-weight: 800; letter-spacing: -0.025em;">{{ $page->title }}</h1>
                <span class="badge badge-muted">Updated {{ $page->updated_at->format('M d, Y') }}</span>
            </div>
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
                <div style="font-size:0.78rem;font-weight:800;text-transform:uppercase;letter-spacing:0.06em;color:var(--text-muted);margin-bottom:10px;">Help &amp; Legal Pages</div>
                <nav class="page-side-nav">
                    @foreach($footerPages as $fp)
                        <a href="{{ route('page.show', $fp->slug) }}" class="{{ $fp->id === $page->id ? 'active' : '' }}">{{ $fp->title }}</a>
                    @endforeach
                </nav>
            </div>

            <div class="card" style="padding: 18px; margin-top: 14px; background: var(--primary-soft); border-color: rgba(5,150,105,0.22);">
                <div style="font-weight:800;font-size:0.95rem;margin-bottom:4px;">Need an Android App?</div>
                <p style="font-size:0.83rem;margin-bottom:12px;">Paste any Google Play link or package name on our homepage.</p>
                <a href="{{ route('home') }}" class="btn btn-primary btn-sm" style="width:100%;">Go to Downloader</a>
            </div>
        </aside>
    </div>
</div>
@endsection
