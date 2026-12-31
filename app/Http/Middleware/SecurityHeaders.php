<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk mencegah XSS, clickjacking, MIME sniffing,
 * kebocoran referrer, dan memaksa HTTPS di produksi.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $csp = implode('; ', array_filter([
            "default-src 'self'",
            "script-src 'self'",                       // tidak ada inline script / eval
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data: blob:",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            // Hanya di HTTPS: di HTTP (mis. diakses lewat IP LAN dari HP) direktif ini
            // membuat browser memaksa CSS/JS/form ke https:// sehingga halaman rusak.
            $request->isSecure() ? 'upgrade-insecure-requests' : null,
        ]));

        $h = $response->headers;
        $h->set('Content-Security-Policy', $csp);
        $h->set('X-Frame-Options', 'DENY');
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');
        $h->set('Cross-Origin-Resource-Policy', 'same-origin');
        $h->remove('X-Powered-By');
        header_remove('X-Powered-By');

        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Halaman admin & pemilih tidak boleh di-cache browser/proxy.
        if ($request->is('panitia*') || $request->is('memilih*')) {
            $h->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $h->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
