<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator SIFARA',
                'email' => 'admin@sifara.com',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'nis_nim' => 'ADM-001',
                'kelas' => 'Sistem Admin',
                'phone' => '081234567890',
                'rfid_uid' => '00000000',
                'face_registered' => true,
            ]
        );
    }
}
