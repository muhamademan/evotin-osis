@extends('admin.layout')
@section('title', 'Token Pemilih')
@section('admin')
@if ($fresh)
    <div class="card fresh">
        <div class="print-only"><h2>Token Pemilih OSIS — {{ \App\Models\Setting::get('school') }}</h2><p>{{ $fresh['batch'] }}</p></div>
        <div class="row between no-print">
            <div>
                <h3>⚠️ Token Baru: {{ $fresh['batch'] }} ({{ count($fresh['codes']) }})</h3>
                <p class="muted">Token disimpan terenkripsi (hash) dan <b>hanya ditampilkan sekali</b>. Cetak atau unduh sekarang, lalu tutup.</p>
            </div>
            <div class="row">
                <button type="button" class="btn btn-ghost btn-sm" data-print>🖨️ Cetak Kartu</button>
                <a class="btn btn-ghost btn-sm" href="{{ route('admin.tokens.fresh.export') }}">⬇️ Unduh CSV</a>
                <form method="POST" action="{{ route('admin.tokens.fresh.dismiss') }}" data-confirm="Sudah dicetak/diunduh? Token tidak bisa ditampilkan lagi.">
                    @csrf @method('DELETE')<button type="submit" class="btn btn-danger btn-sm">Selesai &amp; Tutup</button>
                </form>
            </div>
        </div>
        <div class="token-grid">
            @foreach ($fresh['codes'] as $code)<div class="tk"><small>Token Pemilih OSIS</small>{{ $code }}</div>@endforeach
        </div>
    </div>
@endif

<div class="no-print">
<form class="card" method="POST" action="{{ route('admin.tokens.store') }}">
    @csrf
    <h3>Buat Token Pemilih</h3>
    <p class="muted">Bagikan satu token untuk setiap siswa. Token tidak terhubung dengan pilihan sehingga suara tetap rahasia.</p>
    <div class="row" style="margin-top:16px;align-items:end">
        <div><label for="count">Jumlah</label><input class="input" type="number" id="count" name="count" value="{{ old('count', 30) }}" min="1" max="2000" style="max-width:140px" required></div>
        <div><label for="label">Label / Kelas (opsional)</label><input class="input" id="label" name="label" maxlength="20" placeholder="XII IPA 1" value="{{ old('label') }}"></div>
        <button type="submit" class="btn btn-primary">Generate</button>
    </div>
    @error('count')<div class="field-err">{{ $message }}</div>@enderror
    @error('label')<div class="field-err">{{ $message }}</div>@enderror
</form>

<div class="card">
    <div class="row between"><h3>Batch Token</h3><span class="muted">{{ $used }} terpakai dari {{ $total }}</span></div>
    @if ($batches->isEmpty())
        <div class="empty">Belum ada token.</div>
    @else
        <div style="overflow-x:auto"><table>
            <thead><tr><th>Batch</th><th>Total</th><th>Terpakai</th><th></th></tr></thead>
            <tbody>
            @foreach ($batches as $b)
                <tr>
                    <td>{{ $b->batch }}</td><td>{{ $b->total }}</td>
                    <td><span class="badge {{ $b->used ? 'ok' : 'no' }}">{{ (int) $b->used }}</span></td>
                    <td style="text-align:right">
                        @if ($b->total > $b->used)
                        <form method="POST" action="{{ route('admin.tokens.destroy') }}" data-confirm="Hapus token yang belum terpakai di batch ini?">
                            @csrf @method('DELETE')
                            <input type="hidden" name="batch" value="{{ $b->batch }}">
                            <button type="submit" class="btn btn-danger btn-sm">Hapus yang belum terpakai</button>
                        </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</div>
</div>
@endsection
