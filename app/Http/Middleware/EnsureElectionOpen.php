<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureElectionOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Setting::bool('is_open')) {
            $request->session()->forget(['voter_token_id', 'voter_verified_at']);

            return redirect()->route('home')->with('error', 'Pemilihan sedang ditutup oleh panitia.');
        }

        return $next($request);
    }
}
