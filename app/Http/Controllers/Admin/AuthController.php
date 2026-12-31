<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 900; // kunci 15 menit setelah 5x gagal

    public function show()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $key = 'admin-login|'.Str::transliterate(Str::lower($cred['email'])).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $min = ceil(RateLimiter::availableIn($key) / 60);
            AuditLog::record('login_locked', 'Login terkunci: '.$cred['email']);
            throw ValidationException::withMessages(['email' => "Terlalu banyak percobaan gagal. Coba lagi dalam {$min} menit."]);
        }

        // Timebox menyamakan waktu respons → mencegah enumerasi email lewat timing.
        $ok = (new Timebox)->call(fn () => Auth::attempt([
            'email' => Str::lower($cred['email']),
            'password' => $cred['password'],
            'is_admin' => true,
        ]), 400_000);

        if (! $ok) {
            RateLimiter::hit($key, self::LOCK_SECONDS);
            AuditLog::record('login_failed', 'Login gagal: '.$cred['email']);
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('admin_last_activity', now()->timestamp);

        $user = $request->user();
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        AuditLog::record('login', 'Admin masuk');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        AuditLog::record('logout', 'Admin keluar');
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
