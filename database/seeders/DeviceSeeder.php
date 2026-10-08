<?php

namespace Database\Seeders;

use App\Models\Device;
use Illuminate\Database\Seeder;

class DeviceSeeder extends Seeder
{
    public function run(): void
    {
        Device::firstOrCreate(
            ['device_code' => 'ABSEN-01'],
            [
                'device_name' => 'ESP32 Main Gate Scanner',
                'device_type' => 'ESP32-RC522',
                'ip_address' => '192.168.1.100',
                'status' => 'online',
                'last_seen' => now(),
            ]
        );
    }
}
