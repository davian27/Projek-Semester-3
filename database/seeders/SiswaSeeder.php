<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SiswaSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'andi'],
            [
                'name' => 'Andi Saputra',
                'email' => 'andi@sekolah.sch.id',
                'password' => Hash::make('siswa123'),
                'role' => 'user',
                'nis_nim' => '230001',
                'kelas' => 'XII RPL 1',
                'phone' => '081211112222',
                'rfid_uid' => '93A12B04',
                'face_registered' => true,
            ]
        );

        User::firstOrCreate(
            ['username' => 'budi'],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@sekolah.sch.id',
                'password' => Hash::make('siswa123'),
                'role' => 'user',
                'nis_nim' => '230002',
                'kelas' => 'XII RPL 1',
                'phone' => '081233334444',
                'rfid_uid' => '12C34D56',
                'face_registered' => false,
            ]
        );

        User::firstOrCreate(
            ['username' => 'citra'],
            [
                'name' => 'Citra Lestari',
                'email' => 'citra@sekolah.sch.id',
                'password' => Hash::make('siswa123'),
                'role' => 'user',
                'nis_nim' => '230003',
                'kelas' => 'XII TKJ 2',
                'phone' => '081255556666',
                'rfid_uid' => 'A1B2C3D4',
                'face_registered' => true,
            ]
        );
    }
}
