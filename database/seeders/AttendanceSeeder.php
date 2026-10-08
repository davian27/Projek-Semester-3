<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        $siswa1 = User::where('username', 'andi')->firstOrFail();
        $siswa3 = User::where('username', 'citra')->firstOrFail();

        Attendance::firstOrCreate(
            [
                'user_id' => $siswa1->id,
                'date' => Carbon::today()->toDateString(),
            ],
            [
                'rfid_uid' => $siswa1->rfid_uid,
                'time' => '07:15:00',
                'rfid_verified' => true,
                'face_verified' => true,
                'face_confidence' => 0.95,
                'status' => 'hadir',
                'device_name' => 'ABSEN-01',
                'notes' => 'Absensi tepat waktu',
            ]
        );

        Attendance::firstOrCreate(
            [
                'user_id' => $siswa3->id,
                'date' => Carbon::today()->toDateString(),
            ],
            [
                'rfid_uid' => $siswa3->rfid_uid,
                'time' => '07:45:00',
                'rfid_verified' => true,
                'face_verified' => true,
                'face_confidence' => 0.91,
                'status' => 'terlambat',
                'device_name' => 'ABSEN-01',
                'notes' => 'Terlambat 15 menit',
            ]
        );
    }
}
