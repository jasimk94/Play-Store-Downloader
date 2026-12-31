@extends('admin.layout')

@section('title', 'Legal / CMS Pages')
@section('heading', 'Legal & CMS Pages')

@section('content')
<form action="{{ route('admin.pages.store') }}" method="POST" class="card" style="margin-bottom:20px;display:flex;flex-direction:column;gap:12px;">
    @csrf
    <h2 style="margin:0;font-size:1.05rem;">Create New Page</h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));gap:12px;">
        <div class="field"><label>Title</label><input type="text" name="title" class="control" required></div>
        <div class="field"><label>Slug (URL)</label><input type="text" name="slug" class="control mono" placeholder="about-us" required></div>
        <div class="field"><label>Meta Title</label><input type="text" name="meta_title" class="control"></div>
        <div class="field"><label>Meta Description</label><input type="text" name="meta_description" class="control"></div>
    </div>
    <div class="field">
        <label>HTML Content</label>
        <textarea name="content" rows="4" class="control mono" required></textarea>
    </div>
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:16px;">
        <label class="switch-row"><input type="checkbox" name="show_in_footer" value="1" checked> Show in Footer</label>
        <label class="switch-row"><input type="checkbox" name="is_active" value="1" checked> Published</label>
        <button type="submit" class="btn btn-primary btn-sm">Create Page</button>
    </div>
</form>

<div style="display:flex;flex-direction:column;gap:14px;">
    @foreach($pages as $page)
        <div class="card">
            <form action="{{ route('admin.pages.update', $page) }}" method="POST" style="display:flex;flex-direction:column;gap:10px;">
                @csrf
                @method('PUT')
                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:10px;">
                    <input type="text" name="title" value="{{ $page->title }}" class="control" required>
                    <input type="text" name="slug" value="{{ $page->slug }}" class="control mono" required>
                    <input type="text" name="meta_title" value="{{ $page->meta_title }}" class="control" placeholder="Meta Title">
                    <input type="text" name="meta_description" value="{{ $page->meta_description }}" class="control" placeholder="Meta Description">
                </div>
                <textarea name="content" rows="4" class="control mono" required>{{ $page->content }}</textarea>
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:14px;">
                        <input type="number" name="sort_order" value="{{ $page->sort_order }}" class="control" style="width:90px;">
                        <label class="switch-row"><input type="checkbox" name="show_in_footer" value="1" {{ $page->show_in_footer ? 'checked' : '' }}> Footer</label>
                        <label class="switch-row"><input type="checkbox" name="is_active" value="1" {{ $page->is_active ? 'checked' : '' }}> Published</label>
                        <a href="{{ route('page.show', $page->slug) }}" target="_blank" style="font-size:0.8rem;color:var(--primary);font-weight:600;">Preview ↗</a>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Update Page</button>
                </div>
            </form>
            <form action="{{ route('admin.pages.delete', $page) }}" method="POST" style="margin-top:8px;text-align:right;" onsubmit="return confirm('Delete page?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
            </form>
        </div>
    @endforeach
</div>
@endsection
