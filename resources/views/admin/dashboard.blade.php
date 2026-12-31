@extends('admin.layout')
@section('title', 'Hasil Suara')
@section('admin')
<div class="print-only"><h2>Hasil Pemilihan Ketua OSIS — {{ \App\Models\Setting::get('school') }}</h2><p>Dicetak {{ now()->format('d/m/Y H:i') }}</p></div>
<div class="kpis">
    <div class="kpi"><span>Total Suara</span><b id="kTotal">{{ $total }}</b></div>
    <div class="kpi"><span>Token Dibuat</span><b id="kTokens">{{ $tokens }}</b></div>
    <div class="kpi"><span>Partisipasi</span><b id="kPart">{{ $participation }}%</b></div>
    <div class="kpi"><span>Status</span><b style="font-size:22px">{{ $isOpen ? '🟢 Dibuka' : '🔴 Ditutup' }}</b></div>
</div>
<div class="card" data-results-url="{{ route('admin.results') }}">
    <div class="row between">
        <div>
            <h3>Perolehan Suara Real-time</h3>
            <p class="muted">Diperbarui otomatis setiap 5 detik. <span id="integrity" class="integrity {{ $integrity ? 'ok' : 'bad' }}">{{ $integrity ? '✔ Data konsisten' : '⚠ Jumlah suara ≠ token terpakai' }}</span></p>
        </div>
        <div class="row no-print">
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.results.export') }}">⬇️ Ekspor CSV</a>
            <button type="button" class="btn btn-ghost btn-sm" data-print>🖨️ Cetak</button>
        </div>
    </div>
    <div style="margin-top:12px">
        @forelse ($candidates as $c)
            <div class="result-row" id="res-{{ $c->id }}" style="--c:{{ $c->safeColor() }}">
                <div class="av">@if ($c->photoUrl())<img src="{{ $c->photoUrl() }}" alt="">@else{{ $c->number }}@endif</div>
                <div>
                    <b>No. {{ $c->number }} · {{ $c->chair_name }} &amp; {{ $c->vice_name }}</b>
                    <span class="leader" @if (! ($c->votes_count > 0 && $c->votes_count === $max)) hidden @endif>👑 Unggul</span>
                    <div class="bar"><i data-w="{{ $c->pct }}"></i></div>
                </div>
                <div class="pct"><b data-pct>{{ number_format($c->pct, 1) }}%</b><span data-votes>{{ $c->votes_count }} suara</span></div>
            </div>
        @empty
            <div class="empty">Belum ada kandidat.</div>
        @endforelse
    </div>
</div>
@endsection
