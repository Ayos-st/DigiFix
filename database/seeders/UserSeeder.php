<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Division;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $divisions = Division::pluck('id', 'division_code');
        $defaultPassword = Hash::make('password');

        $users = [
            [
                'employee_code' => 'EMP-001',
                'name' => 'Ilham',
                'email' => 'ilham@digision.id',
                'password' => 'ilham123',
                'role' => Role::Admin,
                'division_code' => 'DIV-OPR',
                'specialization' => null,
            ],
            [
                'employee_code' => 'EMP-009',
                'name' => 'Farhan',
                'email' => 'farhan@digision.id',
                'password' => 'farhan123',
                'role' => Role::Teknisi,
                'division_code' => 'DIV-OPR',
                'specialization' => 'AC & Listrik',
            ],
            [
                'employee_code' => 'EMP-010',
                'name' => 'Tinto',
                'email' => 'tinto@digision.id',
                'password' => 'tinto123',
                'role' => Role::Teknisi,
                'division_code' => 'DIV-OPR',
                'specialization' => 'Plumbing, Furnitur & Jaringan',
            ],
            [
                'employee_code' => 'EMP-014',
                'name' => 'Fikri',
                'email' => 'fikri@digision.id',
                'password' => 'fikri123',
                'role' => Role::Pelapor,
                'division_code' => 'DIV-KEU',
                'specialization' => null,
            ],
            [
                'employee_code' => 'EMP-015',
                'name' => 'Labib',
                'email' => 'labib@digision.id',
                'password' => 'labib123',
                'role' => Role::Pelapor,
                'division_code' => 'DIV-KEU',
                'specialization' => null,
            ],
            [
                'employee_code' => 'EMP-016',
                'name' => 'Nurul',
                'email' => 'nurul@digision.id',
                'password' => 'nurul123',
                'role' => Role::Pelapor,
                'division_code' => 'DIV-HRD',
                'specialization' => null,
            ],
            [
                'employee_code' => 'EMP-017',
                'name' => 'Zahra',
                'email' => 'zahra@digision.id',
                'password' => 'zahra123',
                'role' => Role::Pelapor,
                'division_code' => 'DIV-IT',
                'specialization' => null,
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [
                    'employee_code' => $user['employee_code'],
                    'name' => $user['name'],
                    'password' => isset($user['password']) ? Hash::make($user['password']) : $defaultPassword,
                    'email_verified_at' => now(),
                    'role' => $user['role'],
                    'division_id' => $divisions[$user['division_code']] ?? null,
                    'specialization' => $user['specialization'],
                    'is_active' => true,
                ]
            );
        }
    }
}