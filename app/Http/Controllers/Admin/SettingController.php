<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\Vote;
use App\Models\VoterToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['s' => Setting::allValues()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:60'],
            'school' => ['required', 'string', 'max:80'],
            'period' => ['required', 'string', 'max:20'],
        ]);
        $data['is_open'] = $request->boolean('is_open') ? '1' : '0';
        $data['show_stats'] = $request->boolean('show_stats') ? '1' : '0';

        $wasOpen = Setting::bool('is_open');
        Setting::put($data);
        AuditLog::record('settings_update', 'Ubah pengaturan'.($wasOpen !== ($data['is_open'] === '1') ? ($data['is_open'] === '1' ? ' — pemilihan DIBUKA' : ' — pemilihan DITUTUP') : ''));

        return back()->with('success', 'Pengaturan disimpan.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();
        $user->password = $request->input('password');
        $user->setRememberToken(null);
        $user->save();

        // Keluarkan sesi lain yang mungkin dicuri.
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        $request->session()->regenerate();
        AuditLog::record('password_change', 'Ganti password admin');

        return back()->with('success', 'Password berhasil diganti. Sesi di perangkat lain telah dikeluarkan.');
    }

    public function resetVotes(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'confirm_text' => ['required', 'in:RESET'],
        ], ['confirm_text.in' => 'Ketik RESET (huruf besar) untuk konfirmasi.']);

        DB::transaction(function () {
            Vote::query()->delete();
            VoterToken::query()->update(['used_at' => null]);
        });
        AuditLog::record('votes_reset', 'RESET semua suara');

        return back()->with('success', 'Semua suara telah direset.');
    }
}
