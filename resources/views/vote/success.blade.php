@extends('layouts.app')
@section('title', 'Terima Kasih')
@section('content')
<section class="view active">
    <div class="container center">
        <div class="panel" style="text-align:center">
            <div class="check"><svg viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5 10 17 19 7"/></svg></div>
            <h2>Terima Kasih! 🎉</h2>
            <p class="sub" style="margin-top:8px">Suaramu berhasil direkam secara rahasia. Terima kasih telah berpartisipasi dalam pesta demokrasi sekolah.</p>
            <p style="color:var(--muted);font-size:14px">Kembali ke beranda dalam <b data-countdown="5" data-redirect="{{ route('home') }}">5</b> detik…</p>
            <a class="btn btn-primary w100" href="{{ route('home') }}">Kembali Sekarang</a>
        </div>
    </div>
</section>
@endsection
