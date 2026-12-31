# E-Voting Ketua OSIS (Laravel 12 · PHP 8.4)

Aplikasi pemilihan Ketua & Wakil Ketua OSIS berbasis web: siswa memilih memakai token sekali pakai, panitia memantau hasil secara real-time.

## Menjalankan di komputer sendiri

```bash
composer install
cp .env.example .env          # lewati jika .env sudah ada
php artisan key:generate      # JANGAN diganti lagi setelah token dibuat
php artisan migrate --seed    # buat tabel + 3 kandidat contoh
php artisan storage:link
php artisan osis:admin        # buat akun panitia (password minimal 12 karakter)
php artisan serve
```

Buka `http://127.0.0.1:8000`. Panel panitia ada di `/panitia/masuk`.
Dengan Laravel Herd, folder ini juga bisa langsung dibuka di `http://evoting-osis.test`.

## Alur pemakaian

1. **Panitia** masuk → **Kandidat**: ganti data contoh dengan paslon asli (foto, visi, misi).
2. **Token Pemilih** → generate token per kelas → **Cetak Kartu** / **Unduh CSV** → **Selesai & Tutup**.
   Token hanya ditampilkan **sekali**, karena di database hanya disimpan hash-nya.
3. **Pengaturan** → nyalakan **Buka Pemilihan**.
4. Siswa membuka beranda → **Mulai Memilih** → memasukkan token → memilih → konfirmasi.
5. Pantau di **Hasil Suara** (diperbarui otomatis setiap 5 detik), lalu ekspor CSV atau cetak.

## Fitur keamanan

| Ancaman | Perlindungan |
|---|---|
| Memilih dua kali / race condition | `UPDATE … WHERE used_at IS NULL` atomik di dalam transaksi; sesi pemilih langsung dihapus |
| Menebak token (brute-force) | 32⁸ ≈ 1 triliun kombinasi, dibuat dengan CSPRNG; maks. 30 percobaan gagal per IP / 10 menit; 60 request/menit per IP |
| Database bocor | Token disimpan sebagai HMAC-SHA256 (bukan teks asli); password admin di-hash bcrypt |
| Pilihan siswa terlacak | Tabel `votes` hanya berisi UUID acak + kandidat: tanpa token, tanpa waktu, tanpa ID berurutan. Waktu token dipakai hanya disimpan per hari |
| Brute-force login admin | Akun terkunci 15 menit setelah 5 kali gagal + batas 20 request/menit per IP; semua tercatat di log audit |
| Enumerasi akun / timing attack | Pesan error seragam + `Timebox` (waktu respons selalu sama) |
| Session hijacking / fixation | Sesi terenkripsi, cookie `HttpOnly` + `SameSite=Strict` (+ `Secure` di HTTPS), ID sesi diganti saat login/verifikasi, admin otomatis keluar setelah 20 menit tidak aktif |
| XSS | Escaping Blade `{{ }}`, CSP `script-src 'self'` (tanpa inline script), warna kandidat dibatasi whitelist |
| CSRF | Token CSRF Laravel di semua form + `form-action 'self'` |
| Clickjacking | `X-Frame-Options: DENY` + `frame-ancestors 'none'` |
| SQL Injection | Eloquent / query builder dengan parameter binding |
| Upload file berbahaya | Validasi MIME + dimensi, gambar **dibuat ulang** dengan GD ke WEBP (membuang EXIF & payload tersembunyi), nama file acak |
| Mass assignment / naik hak akses | `is_admin` tidak bisa diisi lewat form; mode strict Eloquent saat pengembangan |
| CSV/Formula injection | Sel yang diawali `= + - @` dinetralkan saat ekspor |
| Aksi berbahaya tidak sengaja | Reset suara wajib memasukkan password + mengetik `RESET` |
| Password lemah | Minimal 12 karakter, huruf besar/kecil, angka, simbol, dan dicek ke database password bocor (HIBP) |
| Cache / kebocoran data di browser | `Cache-Control: no-store` di halaman pemilih & panitia, `noindex` |
| Jejak forensik | Log audit untuk login, login gagal, perubahan kandidat/token/pengaturan, ekspor, dan reset |

Jalankan pengujian keamanan otomatis:

```bash
php artisan test
```

## Checklist sebelum dipakai di server (produksi)

- [ ] `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-sekolah`
- [ ] Pakai **HTTPS** (Let's Encrypt/Cloudflare) dan set `SESSION_SECURE_COOKIE=true`
- [ ] Jika di belakang Cloudflare/reverse proxy: isi `TRUSTED_PROXIES` agar IP siswa terbaca benar
- [ ] Untuk banyak pemilih sekaligus, disarankan MySQL/MariaDB/PostgreSQL (`DB_CONNECTION=mysql`, dst.)
- [ ] Document root web server diarahkan ke folder `public/`, bukan ke root proyek
- [ ] `php artisan config:cache && php artisan route:cache && php artisan view:cache`
- [ ] Izin folder: hanya `storage/` dan `bootstrap/cache/` yang bisa ditulis web server
- [ ] `php.ini`: `expose_php=Off`
- [ ] Backup database secara berkala selama pemilihan
- [ ] **Jangan** mengganti `APP_KEY` setelah token dibuat, karena semua token akan menjadi tidak valid
- [ ] Simpan cetakan token di tempat aman dan bagikan langsung ke siswa
