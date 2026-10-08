<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class AttendanceInformationSeeder extends Seeder
{
    /**
     * Seed sample announcements shown on the attendance kiosk.
     * Existing school settings and non-empty announcements are preserved.
     */
    public function run(): void
    {
        $settings = [];

        if (Storage::exists('settings.json')) {
            $decoded = json_decode(Storage::get('settings.json'), true);
            if (is_array($decoded)) {
                $settings = $decoded;
            }
        }

        if (!empty($settings['announcements'])) {
            return;
        }

        $settings['announcements'] = [
            [
                'category' => 'Pengumuman',
                'title' => 'Pendaftaran OSIS Dibuka',
                'body' => 'Siswa yang berminat dapat mendaftar melalui bagian kesiswaan.',
                'published_at' => now()->subHours(2)->toIso8601String(),
            ],
            [
                'category' => 'Kegiatan Sekolah',
                'title' => 'Jadwal Ujian Tengah Semester',
                'body' => 'Jadwal ujian dapat dilihat di papan pengumuman sekolah.',
                'published_at' => now()->subDay()->toIso8601String(),
            ],
            [
                'category' => 'Informasi',
                'title' => 'Periksa Kembali Data Kehadiran',
                'body' => 'Hubungi wali kelas jika terdapat catatan absensi yang perlu dikoreksi.',
                'published_at' => now()->subDays(2)->toIso8601String(),
            ],
        ];

        Storage::put('settings.json', json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
