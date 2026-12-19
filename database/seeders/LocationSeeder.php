<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            [
                'name' => 'Ruang Server Lt. 2',
                'building' => 'Gedung Utama',
                'floor' => 'Lt. 2',
                'detail' => 'Ruang server & rak jaringan utama',
                'is_active' => true,
            ],
            [
                'name' => 'Pantry Lt. 2',
                'building' => 'Gedung Utama',
                'floor' => 'Lt. 2',
                'detail' => 'Area pantry karyawan lantai 2',
                'is_active' => true,
            ],
            [
                'name' => 'Ruang Divisi Keuangan',
                'building' => 'Gedung Utama',
                'floor' => 'Lt. 3',
                'detail' => 'Area kerja tim keuangan',
                'is_active' => true,
            ],
            [
                'name' => 'Koridor Sayap Barat',
                'building' => 'Sayap Barat',
                'floor' => 'Lt. 1',
                'detail' => 'Koridor utama akses barat',
                'is_active' => true,
            ],
            [
                'name' => 'Ruang Rapat B',
                'building' => 'Sayap Barat',
                'floor' => 'Lt. 1',
                'detail' => 'Ruang rapat berkapasitas 12 orang',
                'is_active' => true,
            ],
            [
                'name' => 'Lobby Utama',
                'building' => 'Gedung Utama',
                'floor' => 'Lt. 1',
                'detail' => 'Area resepsionis dan ruang tunggu tamu',
                'is_active' => true,
            ],
        ];

        foreach ($locations as $location) {
            Location::updateOrCreate(
                [
                    'name' => $location['name'],
                    'building' => $location['building'],
                    'floor' => $location['floor'],
                ],
                $location
            );
        }
    }
}
