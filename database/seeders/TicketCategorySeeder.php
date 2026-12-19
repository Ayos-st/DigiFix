<?php

namespace Database\Seeders;

use App\Models\TicketCategory;
use Illuminate\Database\Seeder;

class TicketCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'IT & Perangkat',
                'description' => 'Komputer, jaringan LAN, printer',
                'is_active' => true,
            ],
            [
                'name' => 'Listrik & Penerangan',
                'description' => 'Lampu, stop kontak, panel listrik',
                'is_active' => true,
            ],
            [
                'name' => 'AC & Tata Udara',
                'description' => 'Pendingin ruangan & ventilasi',
                'is_active' => true,
            ],
            [
                'name' => 'Plumbing/Sanitasi',
                'description' => 'Saluran air, keran, toilet, pantry',
                'is_active' => true,
            ],
            [
                'name' => 'Furnitur/Ruangan',
                'description' => 'Pintu, jendela, meja, kursi kerja',
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            TicketCategory::updateOrCreate(
                ['name' => $category['name']],
                $category
            );
        }
    }
}
