<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Data contoh kandidat. Admin dibuat lewat: php artisan osis:admin */
    public function run(): void
    {
        Setting::put(Setting::DEFAULTS);

        $data = [
            [1, 'Rizky Pratama', 'Nabila Putri', 'XI IPA 1 & XI IPS 2', '#7c5cff',
                'Mewujudkan OSIS yang inovatif, inklusif, dan berprestasi sebagai wadah aspirasi seluruh siswa.',
                ['Membuat platform aspirasi siswa digital', 'Mengadakan festival seni & olahraga tahunan', 'Program mentoring kakak kelas untuk adik kelas', 'Kolaborasi aktif dengan seluruh ekstrakurikuler']],
            [2, 'Aisyah Rahmawati', 'Dimas Saputra', 'XI IPA 3 & XI IPA 2', '#06b6d4',
                'OSIS sebagai penggerak karakter, kepedulian lingkungan, dan semangat literasi di sekolah.',
                ['Gerakan sekolah hijau & bebas sampah plastik', 'Pojok baca dan klub literasi di setiap kelas', 'Bakti sosial rutin setiap semester', 'Transparansi program dan anggaran OSIS']],
            [3, 'Fajar Nugroho', 'Salsabila Zahra', 'XI IPS 1 & XI IPA 4', '#f43f5e',
                'Menjadikan sekolah tempat yang nyaman, kreatif, dan siap menghadapi era digital.',
                ['Pelatihan skill digital & kewirausahaan', 'Kanal media sosial dan podcast sekolah', 'Kompetisi antar kelas setiap bulan', 'Forum diskusi rutin bersama guru dan siswa']],
        ];

        foreach ($data as [$no, $chair, $vice, $classes, $color, $vision, $missions]) {
            Candidate::updateOrCreate(['number' => $no], [
                'chair_name' => $chair, 'vice_name' => $vice, 'classes' => $classes,
                'color' => $color, 'vision' => $vision, 'missions' => $missions,
            ]);
        }
    }
}
