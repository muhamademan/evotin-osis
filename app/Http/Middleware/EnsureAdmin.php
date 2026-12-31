<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /** Logout otomatis bila admin tidak aktif selama N menit. */
    private const IDLE_MINUTES = 20;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_admin) {
            abort(403);
        }

        $last = (int) $request->session()->get('admin_last_activity', 0);
        if ($last && now()->timestamp - $last > self::IDLE_MINUTES * 60) {
            AuditLog::record('logout_idle', 'Sesi berakhir karena tidak aktif');
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors(['email' => 'Sesi berakhir karena tidak aktif. Silakan masuk kembali.']);
        }
        $request->session()->put('admin_last_activity', now()->timestamp);

        return $next($request);
    }
}
