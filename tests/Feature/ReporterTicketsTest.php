<?php

namespace Tests\Feature;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Models\Division;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\TicketAiAnalysis;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReporterTicketsTest extends TestCase
{
    use RefreshDatabase;

    private function createMasterData(): array
    {
        $division = Division::create([
            'division_code' => 'DIV-KEU',
            'name' => 'Divisi Keuangan',
            'is_active' => true,
        ]);

        $category = TicketCategory::create([
            'name' => 'AC & Tata Udara',
            'description' => 'Pendingin ruangan',
            'is_active' => true,
        ]);

        $location = Location::create([
            'name' => 'Ruang Server Lt. 2',
            'building' => 'Gedung Utama',
            'floor' => 'Lt. 2',
            'is_active' => true,
        ]);

        return [$division, $category, $location];
    }

    public function test_sidebar_renders_role_specific_menus(): void
    {
        [$division, $category, $location] = $this->createMasterData();

        $admin = User::factory()->admin()->create(['division_id' => $division->id]);
        $teknisi = User::factory()->teknisi()->create(['division_id' => $division->id]);
        $pelapor = User::factory()->pelapor()->create(['division_id' => $division->id]);

        Ticket::create([
            'ticket_number' => 'TKT-2026-0001',
            'reported_by' => $pelapor->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'AC bocor',
            'description' => 'Menetes di ruang server.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'status' => TicketStatus::MenungguPenugasan,
        ]);

        $this->actingAs($pelapor)
            ->get('/tickets')
            ->assertOk()
            ->assertSee('Tiket Saya')
            ->assertSee('Beri Feedback')
            ->assertDontSee('Karyawan &amp; Divisi', false);

        $this->actingAs($teknisi)
            ->get('/technician/dashboard')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Tiket &amp; Tugas', false)
            ->assertSee('Riwayat Selesai');

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Semua Tiket')
            ->assertSee('Verifikasi Selesai')
            ->assertSee('Analitik Kepuasan')
            ->assertSee('Karyawan &amp; Divisi', false)
            ->assertSee('Kategori &amp; Lokasi', false);
    }

    public function test_reporter_sees_only_own_tickets_with_status_filter_and_technician_label(): void
    {
        [$division, $category, $location] = $this->createMasterData();

        $admin = User::factory()->admin()->create(['division_id' => $division->id]);
        $teknisi = User::factory()->teknisi()->create([
            'name' => 'Farhan',
            'division_id' => $division->id,
            'specialization' => 'AC & Listrik',
        ]);
        $pelapor1 = User::factory()->pelapor()->create(['division_id' => $division->id]);
        $pelapor2 = User::factory()->pelapor()->create(['division_id' => $division->id]);

        $waitingTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0001',
            'reported_by' => $pelapor1->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'AC Ruang Server Bocor',
            'description' => 'Air menetes di dekat rak.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now()->subDay(),
        ]);

        $doneTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0002',
            'reported_by' => $pelapor1->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'Lampu Koridor Mati',
            'description' => 'Lampu padam.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'status' => TicketStatus::Selesai,
            'submitted_at' => now()->subDays(2),
            'completed_at' => now()->subDay(),
        ]);

        TicketAssignment::create([
            'ticket_id' => $doneTicket->id,
            'technician_id' => $teknisi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subDays(2),
            'ended_at' => now()->subDay(),
        ]);

        $otherTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0099',
            'reported_by' => $pelapor2->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'Tiket Milik Pelapor Lain',
            'description' => 'Tidak boleh terlihat.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'status' => TicketStatus::MenungguPenugasan,
        ]);

        $this->actingAs($pelapor1)
            ->get('/tickets')
            ->assertOk()
            ->assertSee($waitingTicket->ticket_number)
            ->assertSee('Menunggu Admin')
            ->assertSee($doneTicket->ticket_number)
            ->assertSee('Farhan')
            ->assertSee('Lihat Progres')
            ->assertDontSee($otherTicket->ticket_number);

        $this->actingAs($pelapor1)
            ->get('/tickets?status=selesai')
            ->assertOk()
            ->assertSee($doneTicket->ticket_number)
            ->assertDontSee($waitingTicket->ticket_number);
    }

    public function test_reporter_can_create_ticket_with_unique_number_and_optional_attachments(): void
    {
        Storage::fake('public');
        [$division, $category, $location] = $this->createMasterData();
        $pelapor = User::factory()->pelapor()->create(['division_id' => $division->id]);

        $photo = UploadedFile::fake()->create('kerusakan.jpg', 512, 'image/jpeg');

        $response = $this->actingAs($pelapor)
            ->post('/tickets', [
                'title' => 'AC Ruang Server Lt. 2 Bocor',
                'description' => 'Unit AC meneteskan air di dekat rak switch.',
                'category_id' => $category->id,
                'location_id' => $location->id,
                'impact' => 'Tinggi',
                'safety_risk' => '1',
                'asset_name' => 'Daikin Split Inverter 2PK',
                'attachments' => [$photo],
            ]);

        $response->assertRedirect(route('tickets.index'));
        $response->assertSessionHas('success');

        $ticket = Ticket::firstOrFail();
        $year = now()->format('Y');

        $this->assertSame("TKT-{$year}-0001", $ticket->ticket_number);
        $this->assertSame(TicketStatus::MenungguPenugasan, $ticket->status);
        $this->assertSame($pelapor->id, $ticket->reported_by);
        $this->assertSame('Daikin Split Inverter 2PK', $ticket->asset_name);
        $this->assertTrue($ticket->safety_risk);

        $this->assertDatabaseHas('ticket_status_logs', [
            'ticket_id' => $ticket->id,
            'from_status' => null,
            'to_status' => TicketStatus::MenungguPenugasan->value,
            'changed_by' => $pelapor->id,
        ]);

        $attachment = TicketAttachment::where('ticket_id', $ticket->id)->firstOrFail();
        $this->assertSame('kerusakan.jpg', $attachment->original_name);
        $this->assertSame($pelapor->id, $attachment->uploaded_by);
        Storage::disk('public')->assertExists($attachment->path);

        // Second ticket gets sequential unique number
        $this->actingAs($pelapor)
            ->post('/tickets', [
                'title' => 'Keran Pantry Bocor',
                'description' => 'Keran wastafel menetes terus.',
                'category_id' => $category->id,
                'location_id' => $location->id,
                'impact' => 'Sedang',
                'safety_risk' => '0',
            ])
            ->assertRedirect(route('tickets.index'));

        $secondTicket = Ticket::where('id', '!=', $ticket->id)->firstOrFail();
        $this->assertSame("TKT-{$year}-0002", $secondTicket->ticket_number);
    }

    public function test_ticket_creation_rejects_oversized_or_invalid_attachments_and_non_reporters(): void
    {
        Storage::fake('public');
        [$division, $category, $location] = $this->createMasterData();
        $pelapor = User::factory()->pelapor()->create(['division_id' => $division->id]);
        $admin = User::factory()->admin()->create(['division_id' => $division->id]);

        // Admin cannot create ticket
        $this->actingAs($admin)
            ->post('/tickets', [
                'title' => 'Test',
                'description' => 'Test',
                'category_id' => $category->id,
                'location_id' => $location->id,
                'impact' => 'Rendah',
                'safety_risk' => '0',
            ])
            ->assertForbidden();

        // File > 2 MB rejected (UAT-15)
        $oversized = UploadedFile::fake()->create('besar.jpg', 2049, 'image/jpeg');
        $this->actingAs($pelapor)
            ->from('/tickets')
            ->post('/tickets', [
                'title' => 'AC Rusak',
                'description' => 'Tidak dingin.',
                'category_id' => $category->id,
                'location_id' => $location->id,
                'impact' => 'Sedang',
                'safety_risk' => '0',
                'attachments' => [$oversized],
            ])
            ->assertRedirect('/tickets')
            ->assertSessionHasErrors('attachments.0');

        // Non-image PDF rejected (UAT-15)
        $pdf = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $this->actingAs($pelapor)
            ->from('/tickets')
            ->post('/tickets', [
                'title' => 'AC Rusak',
                'description' => 'Tidak dingin.',
                'category_id' => $category->id,
                'location_id' => $location->id,
                'impact' => 'Sedang',
                'safety_risk' => '0',
                'attachments' => [$pdf],
            ])
            ->assertRedirect('/tickets')
            ->assertSessionHasErrors('attachments.0');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_reporter_can_view_own_ticket_detail_without_ai_analysis_and_cannot_view_others(): void
    {
        [$division, $category, $location] = $this->createMasterData();
        $pelapor1 = User::factory()->pelapor()->create(['division_id' => $division->id]);
        $pelapor2 = User::factory()->pelapor()->create(['division_id' => $division->id]);
        $teknisi = User::factory()->teknisi()->create(['division_id' => $division->id]);

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0042',
            'reported_by' => $pelapor1->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_name' => 'Daikin Split Inverter',
            'title' => 'AC Ruang Server Bocor',
            'description' => 'Air menetes di dekat kabel power.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'ai_priority' => Priority::Kritis,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
        ]);

        TicketAiAnalysis::create([
            'ticket_id' => $ticket->id,
            'provider' => 'gemini',
            'model_name' => 'gemini-flash',
            'recommended_priority' => Priority::Kritis,
            'rationale' => 'Alasan internal AI rahasia untuk Admin.',
            'processing_status' => 'success',
            'duration_ms' => 1200,
        ]);

        $this->actingAs($pelapor1)
            ->get("/tickets/{$ticket->id}")
            ->assertOk()
            ->assertSee('TKT-2026-0042')
            ->assertSee('AC Ruang Server Bocor')
            ->assertSee('Menunggu Admin')
            ->assertSee('Belum ditetapkan')
            ->assertDontSee('Alasan internal AI rahasia untuk Admin.');

        $this->actingAs($pelapor2)
            ->get("/tickets/{$ticket->id}")
            ->assertForbidden();

        $this->actingAs($teknisi)
            ->get("/tickets/{$ticket->id}")
            ->assertForbidden();
    }
}
