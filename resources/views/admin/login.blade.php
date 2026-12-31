@extends('layouts.app')
@section('title', 'Masuk Panitia')
@section('content')
<section class="view active">
    <div class="container center">
        <form class="panel" method="POST" action="{{ route('admin.login.attempt') }}">
            @csrf
            <div class="icon-badge">🔐</div>
            <h2>Masuk Panel Panitia</h2>
            <p class="sub">Khusus panitia pemilihan. Akses dicatat dalam log audit.</p>
            <label for="email">Email</label>
            <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" maxlength="150">
            <label for="password">Password</label>
            <input class="input" type="password" id="password" name="password" required autocomplete="current-password" maxlength="200">
            <div class="err" role="alert">@error('email'){{ $message }}@enderror</div>
            <button type="submit" class="btn btn-primary w100">Masuk</button>
        </form>
    </div>
</section>
@endsection
