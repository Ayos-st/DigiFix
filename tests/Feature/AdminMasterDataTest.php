<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Division;
use App\Models\Location;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_master_data_pages(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $pelapor = User::factory()->pelapor()->create();

        $this->actingAs($teknisi)->get('/admin/employees')->assertForbidden();
        $this->actingAs($teknisi)->get('/admin/master-data')->assertForbidden();
        $this->actingAs($pelapor)->get('/admin/employees')->assertForbidden();
        $this->actingAs($pelapor)->get('/admin/master-data')->assertForbidden();
    }

    public function test_admin_can_create_and_update_employees_and_divisions(): void
    {
        $division = Division::create([
            'division_code' => 'DIV-OPR',
            'name' => 'Operasional & Sarana',
            'is_active' => true,
        ]);
        $admin = User::factory()->admin()->create(['division_id' => $division->id]);

        $this->actingAs($admin)
            ->get('/admin/employees')
            ->assertOk()
            ->assertSee('Kelola Karyawan');

        // Create division
        $this->actingAs($admin)
            ->post('/admin/divisions', [
                'division_code' => 'DIV-FIN',
                'name' => 'Keuangan',
                'description' => 'Tim finance',
            ])
            ->assertRedirect(route('admin.employees.index'));

        $newDivision = Division::where('division_code', 'DIV-FIN')->firstOrFail();
        $this->assertTrue($newDivision->is_active);

        // Update division + deactivate
        $this->actingAs($admin)
            ->put("/admin/divisions/{$newDivision->id}", [
                'division_code' => 'DIV-FIN',
                'name' => 'Keuangan & Pajak',
                'description' => 'Updated',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.employees.index'));

        $newDivision->refresh();
        $this->assertSame('Keuangan & Pajak', $newDivision->name);
        $this->assertFalse($newDivision->is_active);

        // Create technician with specialization
        $this->actingAs($admin)
            ->post('/admin/employees', [
                'employee_code' => 'EMP-099',
                'name' => 'Teknisi Baru',
                'email' => 'teknisi.baru@digision.id',
                'password' => 'secret123',
                'role' => Role::Teknisi->value,
                'division_id' => $division->id,
                'specialization' => 'AC & Kelistrikan',
            ])
            ->assertRedirect(route('admin.employees.index'));

        $tech = User::where('email', 'teknisi.baru@digision.id')->firstOrFail();
        $this->assertSame(Role::Teknisi, $tech->role);
        $this->assertSame('AC & Kelistrikan', $tech->specialization);
        $this->assertTrue(Hash::check('secret123', $tech->password));
        $this->assertTrue($tech->is_active);

        // Update role to pelapor clears specialization and allows deactivating
        $this->actingAs($admin)
            ->put("/admin/employees/{$tech->id}", [
                'employee_code' => 'EMP-099',
                'name' => 'Teknisi Nonaktif',
                'email' => 'teknisi.baru@digision.id',
                'password' => '',
                'role' => Role::Pelapor->value,
                'division_id' => $division->id,
                'specialization' => 'AC & Kelistrikan',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.employees.index'));

        $tech->refresh();
        $this->assertSame(Role::Pelapor, $tech->role);
        $this->assertNull($tech->specialization);
        $this->assertFalse($tech->is_active);

        // Admin cannot deactivate self
        $response = $this->actingAs($admin)
            ->from('/admin/employees')
            ->put("/admin/employees/{$admin->id}", [
                'employee_code' => $admin->employee_code,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => Role::Admin->value,
                'division_id' => $division->id,
                'is_active' => '0',
            ]);

        $response->assertRedirect('/admin/employees');
        $response->assertSessionHasErrors('is_active');
        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_admin_can_create_and_update_categories_and_locations(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/master-data')
            ->assertOk()
            ->assertSee('Kategori Kerusakan');

        // Create category
        $this->actingAs($admin)
            ->post('/admin/categories', [
                'name' => 'Keamanan & Akses',
                'description' => 'CCTV dan akses kartu',
            ])
            ->assertRedirect(route('admin.master-data.index'));

        $category = TicketCategory::where('name', 'Keamanan & Akses')->firstOrFail();
        $this->assertTrue($category->is_active);

        // Update & deactivate category
        $this->actingAs($admin)
            ->put("/admin/categories/{$category->id}", [
                'name' => 'Keamanan Gedung',
                'description' => 'CCTV, pintu akses',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.master-data.index'));

        $category->refresh();
        $this->assertSame('Keamanan Gedung', $category->name);
        $this->assertFalse($category->is_active);

        // Create location
        $this->actingAs($admin)
            ->post('/admin/locations', [
                'name' => 'Ruang Rapat C',
                'building' => 'Gedung Utama',
                'floor' => 'Lt. 4',
                'detail' => 'Dekat lift timur',
            ])
            ->assertRedirect(route('admin.master-data.index'));

        $location = Location::where('name', 'Ruang Rapat C')->firstOrFail();
        $this->assertTrue($location->is_active);

        // Update & deactivate location
        $this->actingAs($admin)
            ->put("/admin/locations/{$location->id}", [
                'name' => 'Ruang Rapat C1',
                'building' => 'Gedung Utama',
                'floor' => 'Lt. 4',
                'detail' => 'Renovasi',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.master-data.index'));

        $location->refresh();
        $this->assertSame('Ruang Rapat C1', $location->name);
        $this->assertFalse($location->is_active);
    }
}
