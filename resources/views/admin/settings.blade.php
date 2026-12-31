@extends('admin.layout')
@section('title', 'Pengaturan')
@section('admin')
<form class="card" method="POST" action="{{ route('admin.settings.update') }}">
    @csrf @method('PUT')
    <h3>Informasi &amp; Kontrol Pemilihan</h3>
    <label for="title">Judul Aplikasi</label><input class="input" id="title" name="title" maxlength="60" required value="{{ old('title', $s['title']) }}">
    <label for="school">Nama Sekolah</label><input class="input" id="school" name="school" maxlength="80" required value="{{ old('school', $s['school']) }}">
    <label for="period">Periode</label><input class="input" id="period" name="period" maxlength="20" required value="{{ old('period', $s['period']) }}">
    <div class="setting" style="margin-top:12px"><div><b>Buka Pemilihan</b><p class="muted">Jika dimatikan, siswa tidak dapat memberikan suara.</p></div>
        <label class="switch"><input type="checkbox" name="is_open" value="1" @checked($s['is_open'] === '1')><span></span></label></div>
    <div class="setting"><div><b>Tampilkan Statistik di Beranda</b><p class="muted">Jumlah suara masuk &amp; partisipasi (tanpa perolehan per kandidat).</p></div>
        <label class="switch"><input type="checkbox" name="show_stats" value="1" @checked($s['show_stats'] === '1')><span></span></label></div>
    <button type="submit" class="btn btn-primary btn-sm" style="margin-top:16px">Simpan Pengaturan</button>
</form>

<form class="card" method="POST" action="{{ route('admin.settings.password') }}">
    @csrf @method('PUT')
    <h3>Ganti Password Admin</h3>
    <p class="muted">Minimal 12 karakter dengan huruf besar, huruf kecil, angka, dan simbol.</p>
    <label for="current_password">Password Saat Ini</label><input class="input" type="password" id="current_password" name="current_password" required autocomplete="current-password">
    @error('current_password', 'default')<div class="field-err">{{ $message }}</div>@enderror
    <label for="password">Password Baru</label><input class="input" type="password" id="password" name="password" required autocomplete="new-password">
    @error('password')<div class="field-err">{{ $message }}</div>@enderror
    <label for="password_confirmation">Ulangi Password Baru</label><input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
    <button type="submit" class="btn btn-primary btn-sm" style="margin-top:16px">Ganti Password</button>
</form>

<form class="card" method="POST" action="{{ route('admin.settings.reset') }}" style="border-color:rgba(244,63,94,.3)" data-confirm="Yakin RESET semua suara? Tindakan ini tidak dapat dibatalkan.">
    @csrf @method('DELETE')
    <h3 style="color:#fda4af">Zona Berbahaya — Reset Semua Suara</h3>
    <p class="muted">Menghapus seluruh suara dan mengaktifkan kembali semua token. Tercatat di log audit.</p>
    <div class="row" style="align-items:end">
        <div><label for="reset_password">Password Anda</label><input class="input" type="password" id="reset_password" name="current_password" required autocomplete="current-password"></div>
        <div><label for="confirm_text">Ketik RESET</label><input class="input" id="confirm_text" name="confirm_text" required pattern="RESET" autocomplete="off"></div>
        <button type="submit" class="btn btn-danger">Reset Suara</button>
    </div>
    @error('confirm_text')<div class="field-err">{{ $message }}</div>@enderror
</form>
@endsection
