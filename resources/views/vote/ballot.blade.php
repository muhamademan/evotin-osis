@extends('layouts.app')
@section('title', 'Surat Suara')
@section('content')
<section class="view active">
    <div class="container">
        <div class="voter-bar">
            <div class="who">🗳️ Token terverifikasi</div>
            <span style="color:var(--muted);font-size:14px">Sesi berakhir dalam <span class="timer" data-expires="{{ max(0, $expiresIn) }}" data-redirect="{{ route('vote.token') }}">5:00</span></span>
        </div>
        <div class="section-title"><div><h2>Tentukan Pilihanmu</h2><p>Klik "Pilih" pada pasangan calon. Pilihanmu bersifat rahasia.</p></div></div>
        <div class="grid">
            @foreach ($candidates as $c)
                @include('partials.candidate-card', ['c' => $c, 'voting' => true])
            @endforeach
        </div>
    </div>
</section>
@endsection

@push('modals')
<div class="modal" id="mConfirm" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
    <div class="modal-box">
        <div class="modal-head">
            <h2 id="confirmTitle" style="letter-spacing:-.03em">Konfirmasi Pilihan</h2>
            <p style="color:var(--muted);margin-top:6px">Pastikan pilihanmu sudah benar. Suara tidak dapat diubah setelah dikirim.</p>
        </div>
        <div class="modal-body">
            <div class="detail-hero" id="confirmCard" style="padding:18px;border-radius:20px;background:color-mix(in srgb,var(--c) 14%,transparent);border:1px solid color-mix(in srgb,var(--c) 40%,transparent)">
                <div class="ph" style="width:80px;height:80px" id="confirmInitial"></div>
                <div>
                    <div style="color:var(--muted);font-size:13px;font-weight:700" id="confirmNo"></div>
                    <h3 style="font-size:20px;margin-top:4px" id="confirmChair"></h3>
                    <div style="color:var(--muted)" id="confirmVice"></div>
                </div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
            <button type="button" class="btn btn-primary" id="confirmBtn">Ya, Kirim Suara</button>
        </div>
    </div>
</div>
@endpush
