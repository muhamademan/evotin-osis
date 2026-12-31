<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\VoterToken;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Token hanya disimpan sebagai hash. Teks asli token hanya ditampilkan SEKALI
 * setelah dibuat (disimpan sementara di sesi terenkripsi) untuk dicetak/diunduh.
 */
class TokenController extends Controller
{
    public function index(Request $request)
    {
        $batches = VoterToken::select('batch', DB::raw('count(*) as total'), DB::raw('sum(case when used_at is null then 0 else 1 end) as used'), DB::raw('min(created_at) as created'))
            ->groupBy('batch')->orderByDesc('created')->get();

        return view('admin.tokens.index', [
            'batches' => $batches,
            'total' => VoterToken::count(),
            'used' => VoterToken::whereNotNull('used_at')->count(),
            'fresh' => $request->session()->get('fresh_tokens'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'count' => ['required', 'integer', 'min:1', 'max:2000'],
            'label' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9 \-]*$/'],
        ]);

        $batch = trim(($data['label'] ?? '') ?: 'Batch').' '.now()->format('d/m H:i');
        $plain = [];
        $rows = [];
        $now = now();

        while (count($plain) < $data['count']) {
            $code = VoterToken::generatePlain();
            $hash = VoterToken::hash($code);
            if (isset($rows[$hash]) || VoterToken::where('token_hash', $hash)->exists()) {
                continue;
            }
            $plain[] = $code;
            $rows[$hash] = ['token_hash' => $hash, 'batch' => $batch, 'created_at' => $now, 'updated_at' => $now];
        }

        DB::transaction(fn () => collect($rows)->chunk(500)->each(fn ($chunk) => VoterToken::insert($chunk->values()->all())));

        $request->session()->put('fresh_tokens', ['batch' => $batch, 'codes' => $plain]);
        AuditLog::record('tokens_generate', "Membuat {$data['count']} token ({$batch})");

        return redirect()->route('admin.tokens.index')->with('success', "{$data['count']} token berhasil dibuat. Cetak atau unduh sekarang — token tidak dapat ditampilkan lagi.");
    }

    public function exportFresh(Request $request)
    {
        $fresh = $request->session()->get('fresh_tokens');
        abort_unless($fresh, 404);
        AuditLog::record('tokens_export', 'Unduh token '.$fresh['batch']);

        return Csv::download('token-'.Str::slug($fresh['batch']).'.csv', ['No', 'Token', 'Batch'],
            collect($fresh['codes'])->map(fn ($c, $i) => [$i + 1, $c, $fresh['batch']]));
    }

    public function dismissFresh(Request $request)
    {
        $request->session()->forget('fresh_tokens');

        return back()->with('success', 'Daftar token telah dihapus dari layar.');
    }

    public function destroyUnused(Request $request)
    {
        $data = $request->validate(['batch' => ['required', 'string', 'max:60']]);
        $n = VoterToken::where('batch', $data['batch'])->whereNull('used_at')->delete();
        AuditLog::record('tokens_delete', "Hapus {$n} token belum terpakai ({$data['batch']})");

        return back()->with('success', "{$n} token yang belum terpakai dihapus.");
    }
}
