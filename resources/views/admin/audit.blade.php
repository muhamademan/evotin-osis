@extends('admin.layout')
@section('title', 'Log Audit')
@section('admin')
<div class="card">
    <h3>Log Audit</h3>
    <p class="muted">Semua aktivitas panitia &amp; percobaan login tercatat di sini. Log tidak menyimpan pilihan siswa.</p>
    <div style="overflow-x:auto;margin-top:12px"><table>
        <thead><tr><th>Waktu</th><th>Admin</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($logs as $log)
            <tr>
                <td style="white-space:nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                <td>{{ $log->user?->name ?? '—' }}</td>
                <td><span class="badge {{ str_contains($log->action, 'fail') || str_contains($log->action, 'locked') || $log->action === 'votes_reset' ? 'no' : 'ok' }}">{{ $log->action }}</span></td>
                <td>{{ $log->description }}</td>
                <td>{{ $log->ip }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty">Belum ada log.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if ($logs->hasPages())
        <div class="pagination">
            @if ($logs->previousPageUrl())<a href="{{ $logs->previousPageUrl() }}">← Sebelumnya</a>@endif
            <span>Hal. {{ $logs->currentPage() }} / {{ $logs->lastPage() }}</span>
            @if ($logs->nextPageUrl())<a href="{{ $logs->nextPageUrl() }}">Berikutnya →</a>@endif
        </div>
    @endif
</div>
@endsection
