<?php

namespace Tests\Feature;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Models\Division;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\TicketWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TicketClaimAndAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private function seedContext(): array
    {
        $division = Division::create([
            'division_code' => 'DIV-OPR',
            'name' => 'Operasional & Sarana',
            'is_active' => true,
        ]);

        $categoryAc = TicketCategory::create([
            'name' => 'AC & Tata Udara',
            'is_active' => true,
        ]);

        $categoryIt = TicketCategory::create([
            'name' => 'IT & Perangkat',
            'is_active' => true,
        ]);

        $location = Location::create([
            'name' => 'Ruang Server Lt. 2',
            'building' => 'Gedung Utama',
            'floor' => 'Lt. 2',
            'is_active' => true,
        ]);

        $admin = User::factory()->admin()->create(['division_id' => $division->id]);
        $farhan = User::factory()->teknisi()->create([
            'name' => 'Farhan',
            'division_id' => $division->id,
            'specialization' => 'AC & Listrik',
        ]);
        $bimo = User::factory()->teknisi()->create([
            'name' => 'Bimo',
            'division_id' => $division->id,
            'specialization' => 'Plumbing & Jaringan',
        ]);
        $pelapor = User::factory()->pelapor()->create(['division_id' => $division->id]);

        return [$admin, $farhan, $bimo, $pelapor, $categoryAc, $categoryIt, $location];
    }

    public function test_technician_can_take_open_ticket_directly_and_late_technician_receives_taken_message(): void
    {
        [$admin, $farhan, $bimo, $pelapor, $categoryAc, $categoryIt, $location] = $this->seedContext();

        $openAc = Ticket::create([
            'ticket_number' => 'TKT-2026-0042',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'AC Ruang Server Bocor',
            'description' => 'Air menetes.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
        ]);

        $openIt = Ticket::create([
            'ticket_number' => 'TKT-2026-0043',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryIt->id,
            'location_id' => $location->id,
            'title' => 'Kabel HDMI Rusak',
            'description' => 'Perlu ganti kabel.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'status' => TicketStatus::MenungguPenugasan,
        ]);

        $bimoTask = Ticket::create([
            'ticket_number' => 'TKT-2026-0044',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryIt->id,
            'location_id' => $location->id,
            'title' => 'Switch Divisi Mati',
            'description' => 'Tugas milik Bimo.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => Priority::Tinggi,
            'status' => TicketStatus::DalamPengerjaan,
        ]);

        TicketAssignment::create([
            'ticket_id' => $bimoTask->id,
            'technician_id' => $bimo->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        // Filter open tickets before taking
        $this->actingAs($farhan)
            ->get('/technician/tickets?tab=terbuka&search=0042&category_id='.$categoryAc->id)
            ->assertOk()
            ->assertViewHas('openTickets', fn ($tickets) => $tickets->count() === 1 && $tickets->first()->id === $openAc->id);

        // Farhan takes open ticket directly without final_priority set -> immediately DalamPengerjaan
        $this->actingAs($farhan)
            ->post("/technician/tickets/{$openAc->id}/take")
            ->assertRedirect(route('technician.tickets.index', ['tab' => 'tugas-saya', 'ticket' => $openAc->id]));

        $this->assertSame(TicketStatus::DalamPengerjaan, $openAc->refresh()->status);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $openAc->id,
            'technician_id' => $farhan->id,
            'assigned_by' => $farhan->id,
            'ended_at' => null,
        ]);
        $this->assertDatabaseHas('ticket_status_logs', [
            'ticket_id' => $openAc->id,
            'from_status' => TicketStatus::MenungguPenugasan->value,
            'to_status' => TicketStatus::DalamPengerjaan->value,
            'changed_by' => $farhan->id,
        ]);

        // Bimo tries to take the same ticket afterwards -> redirected with error message that ticket was already taken
        $this->actingAs($bimo)
            ->post("/technician/tickets/{$openAc->id}/take")
            ->assertRedirect(route('technician.tickets.index', ['tab' => 'terbuka']))
            ->assertSessionHas('error', "Tiket {$openAc->ticket_number} sudah diambil oleh teknisi lain.");

        // JSON request when ticket is already taken -> 422
        $this->actingAs($bimo)
            ->postJson("/technician/tickets/{$openAc->id}/take")
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Tiket ini sudah diambil oleh teknisi lain atau tidak berstatus Menunggu Penugasan.']);

        // Assignment stays with Farhan
        $this->assertDatabaseCount('ticket_assignments', 2);

        // Policy protects &ticket={id} on tab=tugas-saya
        $this->actingAs($bimo)
            ->get("/technician/tickets?tab=tugas-saya&ticket={$bimoTask->id}")
            ->assertOk()
            ->assertViewHas('selectedTicket', fn ($t) => $t?->id === $bimoTask->id);

        $this->actingAs($farhan)
            ->get("/technician/tickets?tab=tugas-saya&ticket={$bimoTask->id}")
            ->assertForbidden();

        $this->actingAs($farhan)
            ->get("/technician/tickets?tab=tugas-saya&ticket={$openIt->id}")
            ->assertForbidden();

        // Non-technician cannot take tickets
        $this->actingAs($pelapor)->post("/technician/tickets/{$openIt->id}/take")->assertForbidden();
        $this->actingAs($admin)->post("/technician/tickets/{$openIt->id}/take")->assertForbidden();
    }

    public function test_admin_can_manually_assign_technician_even_when_final_priority_is_missing(): void
    {
        [$admin, $farhan, $bimo, $pelapor, $categoryAc, , $location] = $this->seedContext();

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0050',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'AC Ruang Rapat Mati',
            'description' => 'Unit tidak menyala.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
        ]);

        // Manual assign succeeds without final_priority
        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->id}/assign", [
                'technician_id' => $bimo->id,
                'notes' => 'Ditugaskan langsung tanpa prioritas awal.',
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $this->assertSame(TicketStatus::DalamPengerjaan, $ticket->refresh()->status);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'technician_id' => $bimo->id,
            'assigned_by' => $admin->id,
            'notes' => 'Ditugaskan langsung tanpa prioritas awal.',
            'ended_at' => null,
        ]);

        // Non-admin cannot access admin assign/priority routes
        $this->actingAs($farhan)->get('/admin/tickets')->assertForbidden();
        $this->actingAs($farhan)->patch("/admin/tickets/{$ticket->id}/priority", ['final_priority' => 'tinggi'])->assertForbidden();
        $this->actingAs($pelapor)->post("/admin/tickets/{$ticket->id}/assign", ['technician_id' => $bimo->id])->assertForbidden();
    }

    public function test_admin_can_set_and_update_final_priority_and_preserve_initial_priority_set_at(): void
    {
        [$admin, , , $pelapor, $categoryAc, , $location] = $this->seedContext();

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0051',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'AC Kurang Dingin',
            'description' => 'Filter kotor.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
        ]);

        $this->actingAs($admin)
            ->patch("/admin/tickets/{$ticket->id}/priority", [
                'final_priority' => Priority::Tinggi->value,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame(Priority::Tinggi, $ticket->final_priority);
        $this->assertNotNull($ticket->priority_set_at);
        $initialPrioritySetAt = $ticket->priority_set_at->toIso8601String();

        $this->travel(5)->minutes();
        $this->actingAs($admin)
            ->patch("/admin/tickets/{$ticket->id}/priority", [
                'final_priority' => Priority::Sedang->value,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame(Priority::Sedang, $ticket->final_priority);
        $this->assertSame($initialPrioritySetAt, $ticket->priority_set_at->toIso8601String());
    }

    public function test_technician_ui_renders_direct_take_button_and_master_detail_views(): void
    {
        [$admin, $farhan, , $pelapor, $categoryAc, $categoryIt, $location] = $this->seedContext();

        Ticket::create([
            'ticket_number' => 'TKT-2026-0070',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryIt->id,
            'location_id' => $location->id,
            'title' => 'Proyektor Ruang Meeting Mati',
            'description' => 'Tidak ada tampilan sama sekali.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now(),
        ]);

        $myTask = Ticket::create([
            'ticket_number' => 'TKT-2026-0072',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'AC Ruang Server Bocor',
            'description' => 'Air menetes deras di dekat rak switch utama.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => Priority::Kritis,
            'priority_set_at' => now(),
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => now(),
        ]);

        TicketAssignment::create([
            'ticket_id' => $myTask->id,
            'technician_id' => $farhan->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        // Tab Tiket Terbuka: shows Terbuka + Ambil Tiket (with Alpine confirm modal), never claim UI
        $this->actingAs($farhan)
            ->get('/technician/tickets?tab=terbuka')
            ->assertOk()
            ->assertSee('Tiket & Tugas')
            ->assertSee('Proyektor Ruang Meeting Mati')
            ->assertSee('Belum ditetapkan')
            ->assertSee('Terbuka')
            ->assertSee('Ambil Tiket')
            ->assertDontSee('Ajukan Ambil Tiket')
            ->assertDontSee('Diajukan Anda');

        // Tab Tugas Saya: master-detail shows complaint and read-only status label
        $this->actingAs($farhan)
            ->get("/technician/tickets?tab=tugas-saya&ticket={$myTask->id}")
            ->assertOk()
            ->assertSee('AC Ruang Server Bocor')
            ->assertSee('Keluhan Pelapor')
            ->assertSee('Air menetes deras di dekat rak switch utama.')
            ->assertSee('Status Pekerjaan')
            ->assertSee('Dalam Pengerjaan')
            ->assertSee('Prioritas Final: Kritis');
    }

    public function test_admin_ui_removes_claim_tabs_and_allows_manual_assignment_without_priority(): void
    {
        [$admin, $farhan, , $pelapor, $categoryAc, , $location] = $this->seedContext();

        // Give Farhan 1 active task
        $activeTask = Ticket::create([
            'ticket_number' => 'TKT-2026-0080',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'Perbaikan Rutin AC',
            'description' => 'Cuci unit AC.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => Priority::Rendah,
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => now(),
        ]);

        TicketAssignment::create([
            'ticket_id' => $activeTask->id,
            'technician_id' => $farhan->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0081',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'Panel Listrik Lantai 2 Panas',
            'description' => 'Tercium bau hangus dari panel.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now(),
        ]);

        // Admin tickets index: no Permintaan Teknisi tab or claim indicators
        $this->actingAs($admin)
            ->get('/admin/tickets')
            ->assertOk()
            ->assertSee('Semua Tiket Laporan')
            ->assertSee('Belum ditetapkan')
            ->assertSee('Tinjau & Tugaskan')
            ->assertDontSee('Permintaan Teknisi')
            ->assertDontSee('pengaju menunggu');

        // Detail Tiket: manual assign is enabled without final_priority, displays reporter email, no priority gate message
        $this->actingAs($admin)
            ->get("/admin/tickets/{$ticket->id}")
            ->assertOk()
            ->assertSee($pelapor->email)
            ->assertSee('Prioritas Final')
            ->assertSee('Simpan Prioritas Final')
            ->assertSee('Tugaskan Teknisi')
            ->assertDontSee('Tetapkan prioritas final terlebih dahulu')
            ->assertDontSee('Setujui sebagai Teknisi');
    }

    public function test_race_condition_with_stale_ticket_instance_rejects_second_technician_and_keeps_single_assignment(): void
    {
        [, $farhan, $bimo, $pelapor, $categoryAc, , $location] = $this->seedContext();
        $service = app(TicketWorkflowService::class);

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0090',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'AC Lobby Mati Mendadak',
            'description' => 'Unit mati total.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now(),
        ]);

        // Both technicians load the same open ticket before either submits
        $farhanSnapshot = Ticket::findOrFail($ticket->id);
        $bimoSnapshot = Ticket::findOrFail($ticket->id);

        // Farhan wins the race
        $assignment = $service->assignTechnician($farhanSnapshot, $farhan, $farhan);
        $this->assertSame($farhan->id, $assignment->technician_id);
        $this->assertSame(TicketStatus::DalamPengerjaan, $ticket->refresh()->status);

        // Bimo submits with his stale model instance (still thinks status is MenungguPenugasan)
        try {
            $service->assignTechnician($bimoSnapshot, $bimo, $bimo);
            $this->fail('Expected 422 HttpException when second technician races with stale ticket.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
            $this->assertSame(
                'Tiket ini sudah diambil oleh teknisi lain atau tidak berstatus Menunggu Penugasan.',
                $exception->getMessage()
            );
        }

        // Only Farhan's assignment exists
        $this->assertSame(1, TicketAssignment::where('ticket_id', $ticket->id)->count());
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'technician_id' => $farhan->id,
            'ended_at' => null,
        ]);
    }

    public function test_ticket_without_final_priority_can_complete_full_workflow_without_admin_priority(): void
    {
        [, $farhan, , $pelapor, $categoryAc, , $location] = $this->seedContext();

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0091',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'Remote AC Ruang Rapat Hilang',
            'description' => 'Butuh penggantian baterai atau remote cadangan.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now(),
        ]);

        // Technician takes ticket directly without final_priority
        $this->actingAs($farhan)
            ->post("/technician/tickets/{$ticket->id}/take")
            ->assertRedirect(route('technician.tickets.index', ['tab' => 'tugas-saya', 'ticket' => $ticket->id]));

        $this->actingAs($farhan)
            ->get("/technician/tickets?tab=tugas-saya&ticket={$ticket->id}")
            ->assertOk()
            ->assertSee('Belum ditetapkan');

        // Technician logs work and requests verification without final_priority
        $this->actingAs($farhan)
            ->post("/technician/tickets/{$ticket->id}/request-verification", [
                'work_description' => 'Menyiapkan remote cadangan dan menguji unit AC.',
                'result' => 'AC menyala normal pada suhu 23C.',
            ])
            ->assertRedirect(route('technician.tickets.index', ['tab' => 'tugas-saya', 'ticket' => $ticket->id]));

        // Reporter sees Belum ditetapkan in verification queue and can complete the ticket
        $this->actingAs($pelapor)
            ->get('/verifications')
            ->assertOk()
            ->assertSee($ticket->ticket_number)
            ->assertSee('Belum ditetapkan');

        $this->actingAs($pelapor)
            ->post("/tickets/{$ticket->id}/verify", [
                'decision' => 'selesai',
            ])
            ->assertRedirect(route('verifications.index'));

        $ticket->refresh();
        $this->assertSame(TicketStatus::Selesai, $ticket->status);
        $this->assertNull($ticket->final_priority);
        $this->assertNotNull($ticket->completed_at);
    }
}
