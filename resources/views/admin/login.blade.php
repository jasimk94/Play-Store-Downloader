<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - {{ $siteSettings['site_name'] ?? 'APKFlow' }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px;">
    <div class="card" style="width:100%;max-width:420px;padding:32px;">
        <div style="text-align:center;margin-bottom:24px;">
            <span class="brand-mark" style="width:44px;height:44px;border-radius:12px;margin-bottom:12px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M4 20.5v-17c0-.83.67-1.5 1.5-1.5.31 0 .61.1.86.28l13.79 8.5c.72.44.72 1.49 0 1.94l-13.79 8.5A1.5 1.5 0 0 1 4 20.5z"/></svg>
            </span>
            <h1 style="margin:0;font-size:1.4rem;font-weight:800;">Admin Panel Login</h1>
            <p style="margin:4px 0 0;font-size:0.86rem;color:var(--text-muted);">Manage ads, engine mode, SEO, sitemap &amp; apps.</p>
        </div>

        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <form action="{{ route('admin.login.submit') }}" method="POST" style="display:flex;flex-direction:column;gap:14px;">
            @csrf
            <div class="field">
                <label for="email">Admin Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="control" required autofocus>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="control" required>
            </div>
            <label class="switch-row" style="font-weight:500;">
                <input type="checkbox" name="remember">
                Remember me
            </label>
            <button type="submit" class="btn btn-primary" style="width:100%;">Sign In to Admin Panel</button>
        </form>

        <div style="text-align:center;margin-top:18px;font-size:0.82rem;">
            <a href="{{ route('home') }}" style="color:var(--text-muted);">← Back to Website</a>
        </div>
    </div>
</body>
</html>
