<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\VoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// ---------------- Pemilih ----------------
Route::middleware('election.open')->prefix('memilih')->name('vote.')->group(function () {
    Route::get('/', [VoteController::class, 'showToken'])->name('token');
    Route::post('/', [VoteController::class, 'verifyToken'])->middleware('throttle:voter-token')->name('verify');
    Route::get('/surat-suara', [VoteController::class, 'ballot'])->name('ballot');
    Route::post('/surat-suara', [VoteController::class, 'store'])->middleware('throttle:vote')->name('store');
});
Route::get('/memilih/selesai', [VoteController::class, 'success'])->name('vote.success');

// ---------------- Panitia (admin) ----------------
Route::prefix('panitia')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/masuk', [Admin\AuthController::class, 'show'])->name('login');
        Route::post('/masuk', [Admin\AuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.attempt');
    });

    Route::middleware(['auth', 'admin', 'throttle:admin'])->group(function () {
        Route::post('/keluar', [Admin\AuthController::class, 'logout'])->name('logout');

        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/hasil.json', [Admin\DashboardController::class, 'results'])->name('results');
        Route::get('/hasil.csv', [Admin\DashboardController::class, 'export'])->name('results.export');

        Route::resource('kandidat', Admin\CandidateController::class)
            ->except('show')->parameters(['kandidat' => 'candidate'])->names('candidates');

        Route::get('/token', [Admin\TokenController::class, 'index'])->name('tokens.index');
        Route::post('/token', [Admin\TokenController::class, 'store'])->name('tokens.store');
        Route::get('/token/baru.csv', [Admin\TokenController::class, 'exportFresh'])->name('tokens.fresh.export');
        Route::delete('/token/baru', [Admin\TokenController::class, 'dismissFresh'])->name('tokens.fresh.dismiss');
        Route::delete('/token', [Admin\TokenController::class, 'destroyUnused'])->name('tokens.destroy');

        Route::get('/pengaturan', [Admin\SettingController::class, 'edit'])->name('settings');
        Route::put('/pengaturan', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::put('/pengaturan/password', [Admin\SettingController::class, 'password'])->name('settings.password');
        Route::delete('/pengaturan/suara', [Admin\SettingController::class, 'resetVotes'])->name('settings.reset');

        Route::get('/log-audit', [Admin\AuditController::class, 'index'])->name('audit');
    });
});
