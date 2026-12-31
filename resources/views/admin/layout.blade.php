@extends('layouts.app')
@section('content')
<section class="view active">
    <div class="container admin-wrap">
        <aside class="side">
            <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>📊 Hasil Suara</a>
            <a href="{{ route('admin.candidates.index') }}" @class(['active' => request()->routeIs('admin.candidates.*')])>👥 Kandidat</a>
            <a href="{{ route('admin.tokens.index') }}" @class(['active' => request()->routeIs('admin.tokens.*')])>🎟️ Token Pemilih</a>
            <a href="{{ route('admin.settings') }}" @class(['active' => request()->routeIs('admin.settings*')])>⚙️ Pengaturan</a>
            <a href="{{ route('admin.audit') }}" @class(['active' => request()->routeIs('admin.audit')])>🛡️ Log Audit</a>
            <hr>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf<button type="submit">🚪 Keluar</button></form>
        </aside>
        <main>@yield('admin')</main>
    </div>
</section>
@endsection
