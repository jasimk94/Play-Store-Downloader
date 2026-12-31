@extends('admin.layout')

@section('title', 'Admin Profile')
@section('heading', 'Admin Profile & Security')

@section('content')
<form action="{{ route('admin.profile.update') }}" method="POST" class="card" style="max-width:520px;display:flex;flex-direction:column;gap:14px;">
    @csrf
    <div class="field">
        <label>Name</label>
        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="control" required>
    </div>
    <div class="field">
        <label>Email</label>
        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="control" required>
    </div>
    <div class="field">
        <label>New Password (leave blank to keep current)</label>
        <input type="password" name="new_password" class="control" autocomplete="new-password">
    </div>
    <div class="field">
        <label>Confirm New Password</label>
        <input type="password" name="new_password_confirmation" class="control" autocomplete="new-password">
    </div>
    <div>
        <button type="submit" class="btn btn-primary">Save Profile</button>
    </div>
</form>
@endsection
