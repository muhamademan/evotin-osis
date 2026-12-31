<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Vote;
use App\Models\VoterToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Timebox;
use Illuminate\Validation\Rule;

class VoteController extends Controller
{
    /** Sesi pemilih kedaluwarsa setelah 5 menit sejak token diverifikasi. */
    private const SESSION_TTL = 300;

    /** Maks. percobaan token GAGAL per IP dalam 10 menit (anti brute-force). */
    public const MAX_FAILS = 30;

    public function showToken()
    {
        return view('vote.token');
    }

    public function verifyToken(Request $request)
    {
        $request->validate(['token' => ['required', 'string', 'max:20']]);
        $plain = VoterToken::normalize($request->input('token'));

        $failKey = 'token-fail|'.$request->ip();
        if (RateLimiter::tooManyAttempts($failKey, self::MAX_FAILS)) {
            $min = ceil(RateLimiter::availableIn($failKey) / 60);

            return back()->withErrors(['token' => "Terlalu banyak token salah dari perangkat ini. Coba lagi dalam {$min} menit atau hubungi panitia."]);
        }

        // Timebox: waktu respons selalu sama sehingga tidak bisa ditebak lewat timing attack.
        $token = (new Timebox)->call(function () use ($plain) {
            if (strlen($plain) !== VoterToken::LENGTH) {
                return null;
            }

            return VoterToken::where('token_hash', VoterToken::hash($plain))->first();
        }, 300_000);

        if (! $token) {
            RateLimiter::hit($failKey, 600);

            return back()->withErrors(['token' => 'Token tidak valid. Periksa kembali kodenya.']);
        }
        if ($token->used_at) {
            return back()->withErrors(['token' => 'Token ini sudah digunakan untuk memilih.']);
        }

        $request->session()->regenerate(); // cegah session fixation
        $request->session()->put([
            'voter_token_id' => $token->id,
            'voter_verified_at' => now()->timestamp,
        ]);

        return redirect()->route('vote.ballot');
    }

    public function ballot(Request $request)
    {
        if (! $this->voterTokenId($request)) {
            return redirect()->route('vote.token')->withErrors(['token' => 'Sesi berakhir. Masukkan token kembali.']);
        }

        return view('vote.ballot', [
            'candidates' => Candidate::orderBy('number')->get(),
            'expiresIn' => self::SESSION_TTL - (now()->timestamp - (int) $request->session()->get('voter_verified_at')),
        ]);
    }

    public function store(Request $request)
    {
        $tokenId = $this->voterTokenId($request);
        if (! $tokenId) {
            return redirect()->route('vote.token')->withErrors(['token' => 'Sesi berakhir. Masukkan token kembali.']);
        }

        $data = $request->validate([
            'candidate_id' => ['required', 'integer', Rule::exists('candidates', 'id')],
        ]);

        $ok = DB::transaction(function () use ($tokenId, $data) {
            // UPDATE bersyarat atomik: hanya berhasil jika token belum dipakai.
            // Ini mencegah double voting walau ada request bersamaan (race condition).
            // Waktu disimpan per hari saja supaya urutan pemilih tidak bisa dicocokkan dengan suara.
            $affected = VoterToken::whereKey($tokenId)
                ->whereNull('used_at')
                ->update(['used_at' => now()->startOfDay(), 'updated_at' => now()->startOfDay()]);

            if ($affected !== 1) {
                return false;
            }

            Vote::create(['candidate_id' => $data['candidate_id']]);

            return true;
        });

        // Hapus sesi pemilih apa pun hasilnya.
        $request->session()->forget(['voter_token_id', 'voter_verified_at']);
        $request->session()->regenerate();

        if (! $ok) {
            return redirect()->route('vote.token')->withErrors(['token' => 'Token ini sudah digunakan untuk memilih.']);
        }

        return redirect()->route('vote.success')->with('voted', true);
    }

    public function success(Request $request)
    {
        if (! $request->session()->get('voted')) {
            return redirect()->route('home');
        }

        return view('vote.success');
    }

    private function voterTokenId(Request $request): ?int
    {
        $id = $request->session()->get('voter_token_id');
        $at = (int) $request->session()->get('voter_verified_at');

        if (! $id || now()->timestamp - $at > self::SESSION_TTL) {
            $request->session()->forget(['voter_token_id', 'voter_verified_at']);

            return null;
        }

        return (int) $id;
    }
}
