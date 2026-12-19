<?php

namespace Database\Seeders;

use App\Models\Division;
use Illuminate\Database\Seeder;

class DivisionSeeder extends Seeder
{
    public function run(): void
    {
        $divisions = [
            [
                'division_code' => 'DIV-OPR',
                'name' => 'Operasional & Sarana',
                'description' => 'Pengelolaan fasilitas, pemeliharaan gedung, dan sarana operasional kantor.',
                'is_active' => true,
            ],
            [
                'division_code' => 'DIV-KEU',
                'name' => 'Divisi Keuangan',
                'description' => 'Administrasi keuangan, akuntansi, dan pengelolaan anggaran.',
                'is_active' => true,
            ],
            [
                'division_code' => 'DIV-HRD',
                'name' => 'Sumber Daya Manusia',
                'description' => 'Pengelolaan SDM, kepegawaian, dan administrasi umum.',
                'is_active' => true,
            ],
            [
                'division_code' => 'DIV-IT',
                'name' => 'Teknologi Informasi',
                'description' => 'Infrastruktur jaringan, server, dan sistem informasi internal.',
                'is_active' => true,
            ],
        ];

        foreach ($divisions as $division) {
            Division::updateOrCreate(
                ['division_code' => $division['division_code']],
                $division
            );
        }
    }
}
