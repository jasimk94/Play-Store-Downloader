@extends('admin.layout')

@section('title', 'FAQ Manager')
@section('heading', 'FAQ Manager')

@section('content')
<form action="{{ route('admin.faqs.store') }}" method="POST" class="card" style="margin-bottom:20px;display:flex;flex-direction:column;gap:12px;">
    @csrf
    <h2 style="margin:0;font-size:1.05rem;">Add New FAQ</h2>
    <div class="field">
        <label>Question</label>
        <input type="text" name="question" class="control" required>
    </div>
    <div class="field">
        <label>Answer</label>
        <textarea name="answer" rows="3" class="control" required></textarea>
    </div>
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:16px;">
        <div class="field" style="width:120px;">
            <label>Order</label>
            <input type="number" name="sort_order" value="0" class="control">
        </div>
        <label class="switch-row" style="margin-top:18px;"><input type="checkbox" name="is_active" value="1" checked> Active</label>
        <button type="submit" class="btn btn-primary btn-sm" style="margin-top:18px;">Add FAQ</button>
    </div>
</form>

<div style="display:flex;flex-direction:column;gap:12px;">
    @foreach($faqs as $faq)
        <div class="card">
            <form action="{{ route('admin.faqs.update', $faq) }}" method="POST" style="display:flex;flex-direction:column;gap:10px;">
                @csrf
                @method('PUT')
                <input type="text" name="question" value="{{ $faq->question }}" class="control" required>
                <textarea name="answer" rows="2" class="control" required>{{ $faq->answer }}</textarea>
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                    <div style="display:flex;align-items:center;gap:14px;">
                        <input type="number" name="sort_order" value="{{ $faq->sort_order }}" class="control" style="width:90px;">
                        <label class="switch-row"><input type="checkbox" name="is_active" value="1" {{ $faq->is_active ? 'checked' : '' }}> Active</label>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                    </div>
                </div>
            </form>
            <form action="{{ route('admin.faqs.delete', $faq) }}" method="POST" style="margin-top:8px;text-align:right;" onsubmit="return confirm('Delete FAQ?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
            </form>
        </div>
    @endforeach
</div>
@endsection
