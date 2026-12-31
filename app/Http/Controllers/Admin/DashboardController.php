<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\Setting;
use App\Models\Vote;
use App\Models\VoterToken;
use App\Support\Csv;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', $this->summary());
    }

    /** Endpoint JSON untuk pembaruan hasil real-time. */
    public function results()
    {
        $s = $this->summary();

        return response()->json([
            'total' => $s['total'],
            'tokens' => $s['tokens'],
            'participation' => $s['participation'],
            'integrity' => $s['integrity'],
            'candidates' => $s['candidates']->map(fn ($c) => ['id' => $c->id, 'votes' => $c->votes_count, 'pct' => $c->pct]),
        ]);
    }

    public function export()
    {
        $s = $this->summary();
        AuditLog::record('export_results', 'Ekspor hasil suara');

        $rows = $s['candidates']->map(fn ($c) => [$c->number, $c->chair_name, $c->vice_name, $c->votes_count, $c->pct.'%'])->all();
        $rows[] = ['', '', 'Total', $s['total'], ''];

        return Csv::download('hasil-pemilihan-osis-'.now()->format('Ymd-His').'.csv', ['No', 'Ketua', 'Wakil', 'Suara', 'Persentase'], $rows);
    }

    private function summary(): array
    {
        $total = Vote::count();
        $tokens = VoterToken::count();
        $used = VoterToken::whereNotNull('used_at')->count();

        $candidates = Candidate::withCount('votes')->orderBy('number')->get()
            ->each(fn ($c) => $c->pct = $total ? round($c->votes_count / $total * 100, 1) : 0);

        return [
            'total' => $total,
            'tokens' => $tokens,
            'used' => $used,
            'participation' => $tokens ? round($used / $tokens * 100) : 0,
            // Pemeriksaan integritas: jumlah suara harus sama dengan token terpakai.
            'integrity' => $total === $used,
            'candidates' => $candidates,
            'max' => $candidates->max('votes_count'),
            'isOpen' => Setting::bool('is_open'),
        ];
    }
}
