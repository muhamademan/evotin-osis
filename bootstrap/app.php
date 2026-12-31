<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureElectionOpen;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'election.open' => EnsureElectionOpen::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));

        // Proxy tepercaya diatur lewat TRUSTED_PROXIES di .env (lihat AppServiceProvider).
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Jangan pernah catat password/token ke log.
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'token']);
    })->create();
