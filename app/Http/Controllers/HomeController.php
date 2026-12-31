<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Setting;
use App\Models\Vote;
use App\Models\VoterToken;

class HomeController extends Controller
{
    public function __invoke()
    {
        $stats = null;
        if (Setting::bool('show_stats')) {
            $tokens = VoterToken::count();
            $votes = Vote::count();
            $stats = ['votes' => $votes, 'participation' => $tokens ? round(VoterToken::whereNotNull('used_at')->count() / $tokens * 100) : 0];
        }

        return view('home', [
            'candidates' => Candidate::orderBy('number')->get(),
            'stats' => $stats,
        ]);
    }
}
