@extends('layouts.app')
@section('title', 'Verifikasi Pemilih')
@section('content')
<section class="view active">
    <div class="container center">
        <form class="panel" method="POST" action="{{ route('vote.verify') }}" autocomplete="off">
            @csrf
            <div class="icon-badge">🎟️</div>
            <h2>Verifikasi Pemilih</h2>
            <p class="sub">Masukkan kode token yang dibagikan panitia. Setiap token hanya bisa digunakan satu kali.</p>
            <label for="token">Kode Token</label>
            <input class="input big" id="token" name="token" maxlength="8" placeholder="XXXXXXXX" required autofocus
                   autocapitalize="characters" spellcheck="false" inputmode="text">
            <div class="err" role="alert">@error('token'){{ $message }}@enderror</div>
            <button type="submit" class="btn btn-primary w100">Verifikasi &amp; Lanjutkan</button>
            <a class="btn btn-ghost w100" style="margin-top:10px" href="{{ route('home') }}">Kembali</a>
        </form>
    </div>
</section>
@endsection
