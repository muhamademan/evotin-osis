@extends('admin.layout')
@section('title', 'Kandidat')
@section('admin')
<div class="card">
    <div class="row between">
        <div><h3>Daftar Pasangan Calon</h3><p class="muted">Tambah, ubah, atau hapus kandidat.</p></div>
        <a class="btn btn-primary btn-sm" href="{{ route('admin.candidates.create') }}">＋ Tambah Kandidat</a>
    </div>
    @forelse ($candidates as $c)
        <div class="list-cand" style="--c:{{ $c->safeColor() }}">
            <div class="av">@if ($c->photoUrl())<img src="{{ $c->photoUrl() }}" alt="">@else{{ $c->number }}@endif</div>
            <div class="info"><b>No. {{ $c->number }} · {{ $c->chair_name }} &amp; {{ $c->vice_name }}</b><br><small>{{ $c->votes_count }} suara · {{ count($c->missions) }} misi</small></div>
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.candidates.edit', $c) }}">Ubah</a>
            <form method="POST" action="{{ route('admin.candidates.destroy', $c) }}" data-confirm="Hapus paslon No. {{ $c->number }}?">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
            </form>
        </div>
    @empty
        <div class="empty">Belum ada kandidat.</div>
    @endforelse
</div>
@endsection
