@php($s = \App\Models\Setting::allValues())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', $s['title']) · {{ $s['school'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=2">
</head>
<body>
<nav>
    <div class="container">
        <a href="{{ route('home') }}" class="brand" style="color:inherit;text-decoration:none">
            <div class="logo">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 12 2 2 4-4"/><path d="M5 7c0-1.1.9-2 2-2h10a2 2 0 0 1 2 2v12H5V7Z"/><path d="M22 19H2"/></svg>
            </div>
            <div><span>{{ $s['title'] }}</span><small>{{ $s['school'] }}</small></div>
        </a>
        <div class="row">
            <a class="btn btn-ghost btn-sm" href="{{ route('home') }}">Beranda</a>
            @auth
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.dashboard') }}">Panel Admin</a>
            @endauth
        </div>
    </div>
</nav>

<div class="container">
    @if (session('success'))<div class="alert ok" role="status">✅ {{ session('success') }}</div>@endif
    @if (session('error'))<div class="alert bad" role="alert">⛔ {{ session('error') }}</div>@endif
</div>

@yield('content')

<footer class="container">© {{ now()->year }} {{ $s['school'] }} · Sistem E-Voting Ketua OSIS</footer>
@stack('modals')
<script src="{{ asset('js/app.js') }}?v=1" defer></script>
</body>
</html>
