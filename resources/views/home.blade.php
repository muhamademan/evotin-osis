@extends('layouts.app')
@php($open = \App\Models\Setting::bool('is_open'))
@section('content')
<section class="view active">
    <div class="container">
        <div class="hero">
            <span class="pill"><span class="dot {{ $open ? '' : 'closed' }}"></span>{{ $open ? 'Pemilihan sedang berlangsung' : 'Pemilihan ditutup' }}</span>
            <h1>Suaramu Menentukan <span class="grad">Masa Depan</span> Sekolah</h1>
            <p>Pilih Ketua &amp; Wakil Ketua OSIS {{ \App\Models\Setting::get('school') }} periode {{ \App\Models\Setting::get('period') }} secara jujur, rahasia, dan langsung.</p>
            <div class="hero-actions">
                @if ($open && $candidates->isNotEmpty())
                    <a class="btn btn-primary" href="{{ route('vote.token') }}">Mulai Memilih
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 5l7 7-7 7"/></svg></a>
                @else
                    <button class="btn btn-primary" disabled>Pemilihan Belum Dibuka</button>
                @endif
                <a class="btn btn-ghost" href="#kandidat">Lihat Kandidat</a>
            </div>
            <div class="stats">
                <div class="stat"><b>{{ $candidates->count() }}</b><span>Pasangan Calon</span></div>
                <div class="stat"><b>{{ $stats['votes'] ?? '—' }}</b><span>Suara Masuk</span></div>
                <div class="stat"><b>{{ $stats ? $stats['participation'].'%' : '—' }}</b><span>Partisipasi</span></div>
            </div>
        </div>
        <div class="section-title" id="kandidat">
            <div><h2>Kenali Kandidatmu</h2><p>Baca visi &amp; misi sebelum menentukan pilihan.</p></div>
        </div>
        <div class="grid">
            @forelse ($candidates as $c)
                @include('partials.candidate-card', ['c' => $c])
            @empty
                <div class="empty">Belum ada kandidat.</div>
            @endforelse
        </div>
    </div>
</section>
@endsection
