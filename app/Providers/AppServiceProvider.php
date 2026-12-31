<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Dibaca di sini (bukan di bootstrap/app.php) karena .env belum dimuat di sana.
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies);
        }

        // Paksa HTTPS di produksi.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Tangkap bug mass-assignment / lazy loading saat pengembangan.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Kebijakan password admin.
        Password::defaults(fn () => Password::min(12)->letters()->mixedCase()->numbers()->symbols()
            ->when($this->app->isProduction(), fn ($r) => $r->uncompromised()));

        // ---- Rate limiting (anti brute-force & spam) ----
        RateLimiter::for('admin-login', fn (Request $r) => [
            Limit::perMinute(20)->by('login-ip|'.$r->ip()),
        ]);

        // Banyak komputer sekolah bisa berbagi satu IP (NAT), jadi batas per IP longgar
        // dan dikombinasikan dengan batas ketat per sesi.
        // Banyak komputer sekolah bisa berbagi satu IP (NAT), jadi batas request per IP longgar.
        // Percobaan token yang GAGAL dibatasi lebih ketat di VoteController.
        RateLimiter::for('voter-token', fn (Request $r) => Limit::perMinute(60)->by('token-ip|'.$r->ip()));

        RateLimiter::for('vote', fn (Request $r) => Limit::perMinute(10)->by('vote|'.$r->session()->getId()));
        RateLimiter::for('admin', fn (Request $r) => Limit::perMinute(120)->by('admin|'.($r->user()?->id ?? $r->ip())));
    }
}
