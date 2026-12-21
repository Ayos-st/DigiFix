<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Models\Division;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\TicketAiAnalysis;
use App\Models\TicketAssignment;
use App\Models\TicketCategory;
use App\Models\TicketClaim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_technician_can_submit_claim_and_filter_open_tickets_and_policy_protects_active_task_param(): void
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

        // Submit claim
        $this->actingAs($farhan)
            ->post("/technician/tickets/{$openAc->id}/claims", [
                'note' => 'Saya siap menangani AC.',
            ])
            ->assertRedirect(route('technician.tickets.index', ['tab' => 'terbuka']));

        $this->assertDatabaseHas('ticket_claims', [
            'ticket_id' => $openAc->id,
            'technician_id' => $farhan->id,
            'status' => ClaimStatus::Pending->value,
            'note' => 'Saya siap menangani AC.',
        ]);

        // Duplicate pending claim rejected
        $this->actingAs($farhan)
            ->from('/technician/tickets?tab=terbuka')
            ->post("/technician/tickets/{$openAc->id}/claims")
            ->assertRedirect('/technician/tickets?tab=terbuka')
            ->assertSessionHasErrors('claim');

        // Filter open tickets by search and category
        $this->actingAs($farhan)
            ->get('/technician/tickets?tab=terbuka&search=0042&category_id='.$categoryAc->id)
            ->assertOk()
            ->assertViewHas('openTickets', fn ($tickets) => $tickets->count() === 1 && $tickets->first()->id === $openAc->id);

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
    }

    public function test_approve_claim_and_manual_assign_return_422_when_final_priority_is_missing(): void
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
            'ai_priority' => Priority::Tinggi,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
        ]);

        $claim = TicketClaim::create([
            'ticket_id' => $ticket->id,
            'technician_id' => $farhan->id,
            'status' => ClaimStatus::Pending,
        ]);

        // Approve claim without final_priority -> HTTP 422
        $this->actingAs($admin)
            ->post("/admin/claims/{$claim->id}/approve")
            ->assertStatus(422)
            ->assertSee('Tetapkan prioritas final terlebih dahulu');

        $this->actingAs($admin)
            ->postJson("/admin/claims/{$claim->id}/approve")
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Tetapkan prioritas final terlebih dahulu']);

        // Manual assign without final_priority -> HTTP 422
        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->id}/assign", ['technician_id' => $bimo->id])
            ->assertStatus(422)
            ->assertSee('Tetapkan prioritas final terlebih dahulu');

        $this->actingAs($admin)
            ->postJson("/admin/tickets/{$ticket->id}/assign", ['technician_id' => $bimo->id])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Tetapkan prioritas final terlebih dahulu']);

        $this->assertSame(TicketStatus::MenungguPenugasan, $ticket->refresh()->status);
        $this->assertSame(ClaimStatus::Pending, $claim->refresh()->status);
        $this->assertDatabaseCount('ticket_assignments', 0);
    }

    public function test_admin_can_set_and_override_final_priority_with_required_reason_and_priority_set_at(): void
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
            'ai_priority' => Priority::Sedang,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
        ]);

        // Override ai_priority without reason -> validation error
        $this->actingAs($admin)
            ->from("/admin/tickets/{$ticket->id}")
            ->patch("/admin/tickets/{$ticket->id}/priority", [
                'final_priority' => Priority::Tinggi->value,
                'priority_override_reason' => '',
            ])
            ->assertRedirect("/admin/tickets/{$ticket->id}")
            ->assertSessionHasErrors('priority_override_reason');

        $this->assertNull($ticket->refresh()->priority_set_at);

        // Override with reason -> succeeds and sets priority_set_at
        $this->actingAs($admin)
            ->patch("/admin/tickets/{$ticket->id}/priority", [
                'final_priority' => Priority::Tinggi->value,
                'priority_override_reason' => 'Ruangan akan dipakai rapat direksi.',
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame(Priority::Tinggi, $ticket->final_priority);
        $this->assertSame('Ruangan akan dipakai rapat direksi.', $ticket->priority_override_reason);
        $this->assertNotNull($ticket->priority_set_at);
        $initialPrioritySetAt = $ticket->priority_set_at->toIso8601String();

        // Subsequent update matching AI clears override reason and preserves initial priority_set_at
        $this->travel(5)->minutes();
        $this->actingAs($admin)
            ->patch("/admin/tickets/{$ticket->id}/priority", [
                'final_priority' => Priority::Sedang->value,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame(Priority::Sedang, $ticket->final_priority);
        $this->assertNull($ticket->priority_override_reason);
        $this->assertSame($initialPrioritySetAt, $ticket->priority_set_at->toIso8601String());
    }

    public function test_approve_claim_assigns_pic_auto_rejects_competitors_and_transitions_status(): void
    {
        [$admin, $farhan, $bimo, $pelapor, $categoryAc, , $location] = $this->seedContext();

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0052',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'AC Ruang Server Bocor',
            'description' => 'Butuh perbaikan segera.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'ai_priority' => Priority::Kritis,
            'final_priority' => Priority::Kritis,
            'priority_set_at' => now(),
            'status' => TicketStatus::MenungguPenugasan,
        ]);

        $farhanClaim = TicketClaim::create([
            'ticket_id' => $ticket->id,
            'technician_id' => $farhan->id,
            'note' => 'Sesuai spesialisasi AC.',
            'status' => ClaimStatus::Pending,
        ]);

        $bimoClaim = TicketClaim::create([
            'ticket_id' => $ticket->id,
            'technician_id' => $bimo->id,
            'note' => 'Siap membantu.',
            'status' => ClaimStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->post("/admin/claims/{$farhanClaim->id}/approve")
            ->assertRedirect(route('admin.tickets.index', ['tab' => 'permintaan']));

        $farhanClaim->refresh();
        $bimoClaim->refresh();
        $ticket->refresh();

        $this->assertSame(ClaimStatus::Approved, $farhanClaim->status);
        $this->assertSame($admin->id, $farhanClaim->reviewed_by);
        $this->assertNotNull($farhanClaim->reviewed_at);

        $this->assertSame(ClaimStatus::Rejected, $bimoClaim->status);
        $this->assertSame($admin->id, $bimoClaim->reviewed_by);
        $this->assertNotNull($bimoClaim->reviewed_at);

        $this->assertSame(TicketStatus::DalamPengerjaan, $ticket->status);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'technician_id' => $farhan->id,
            'assigned_by' => $admin->id,
            'ended_at' => null,
        ]);
        $this->assertDatabaseHas('ticket_status_logs', [
            'ticket_id' => $ticket->id,
            'from_status' => TicketStatus::MenungguPenugasan->value,
            'to_status' => TicketStatus::DalamPengerjaan->value,
            'changed_by' => $admin->id,
        ]);
    }

    public function test_admin_can_reject_claim_and_manually_assign_technician_and_compute_workload(): void
    {
        [$admin, $farhan, $bimo, $pelapor, $categoryAc, $categoryIt, $location] = $this->seedContext();

        // Farhan has 1 active (DalamPengerjaan) and 1 completed (Selesai, ended_at set) -> active workload = 1
        $activeTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0060',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'Tiket Aktif Farhan',
            'description' => 'Sedang dikerjakan.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::DalamPengerjaan,
        ]);
        TicketAssignment::create([
            'ticket_id' => $activeTicket->id,
            'technician_id' => $farhan->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subHour(),
        ]);

        $doneTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0061',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'Tiket Selesai Farhan',
            'description' => 'Sudah selesai.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => Priority::Rendah,
            'status' => TicketStatus::Selesai,
            'completed_at' => now(),
        ]);
        TicketAssignment::create([
            'ticket_id' => $doneTicket->id,
            'technician_id' => $farhan->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subDays(2),
            'ended_at' => now()->subDay(),
        ]);

        // Ticket for claim reject + manual assign
        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0062',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryIt->id,
            'location_id' => $location->id,
            'title' => 'Switch Ruang Keuangan Putus',
            'description' => 'Tidak ada koneksi LAN.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => Priority::Tinggi,
            'priority_set_at' => now(),
            'status' => TicketStatus::MenungguPenugasan,
        ]);

        $claim = TicketClaim::create([
            'ticket_id' => $ticket->id,
            'technician_id' => $farhan->id,
            'status' => ClaimStatus::Pending,
        ]);

        // Check pendingClaimsCount and workload on Admin tickets view
        $this->actingAs($admin)
            ->get('/admin/tickets?tab=permintaan')
            ->assertOk()
            ->assertViewHas('pendingClaimsCount', 1)
            ->assertViewHas('pendingClaims', function ($claims) use ($farhan) {
                $first = $claims->first();

                return $first !== null
                    && $first->technician->id === $farhan->id
                    && (int) $first->technician->active_tasks_count === 1;
            });

        // Reject claim
        $this->actingAs($admin)
            ->post("/admin/claims/{$claim->id}/reject")
            ->assertRedirect(route('admin.tickets.index', ['tab' => 'permintaan']));

        $claim->refresh();
        $this->assertSame(ClaimStatus::Rejected, $claim->status);
        $this->assertSame($admin->id, $claim->reviewed_by);
        $this->assertNotNull($claim->reviewed_at);

        // Manual assign Bimo
        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->id}/assign", [
                'technician_id' => $bimo->id,
                'notes' => 'Sesuai spesialisasi jaringan.',
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $this->assertSame(TicketStatus::DalamPengerjaan, $ticket->refresh()->status);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticket->id,
            'technician_id' => $bimo->id,
            'assigned_by' => $admin->id,
            'notes' => 'Sesuai spesialisasi jaringan.',
            'ended_at' => null,
        ]);

        // Non-admin cannot access admin claim/assign routes
        $this->actingAs($farhan)->get('/admin/tickets')->assertForbidden();
        $this->actingAs($farhan)->patch("/admin/tickets/{$ticket->id}/priority", ['final_priority' => 'tinggi'])->assertForbidden();
        $this->actingAs($pelapor)->post("/admin/tickets/{$ticket->id}/assign", ['technician_id' => $bimo->id])->assertForbidden();
    }

    public function test_technician_ui_hides_ai_priority_and_renders_open_and_master_detail_views(): void
    {
        [$admin, $farhan, , $pelapor, $categoryAc, $categoryIt, $location] = $this->seedContext();

        $unclaimedOpen = Ticket::create([
            'ticket_number' => 'TKT-2026-0070',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryIt->id,
            'location_id' => $location->id,
            'title' => 'Proyektor Ruang Meeting Mati',
            'description' => 'Tidak ada tampilan sama sekali.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'ai_priority' => Priority::Kritis,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now(),
        ]);

        TicketAiAnalysis::create([
            'ticket_id' => $unclaimedOpen->id,
            'provider' => 'openai',
            'model_name' => 'gpt-4o-mini',
            'recommended_priority' => Priority::Kritis,
            'rationale' => 'Alasan AI rahasia yang tidak boleh dilihat teknisi.',
            'processing_status' => 'success',
            'duration_ms' => 1100,
            'created_at' => now(),
        ]);

        $claimedOpen = Ticket::create([
            'ticket_number' => 'TKT-2026-0071',
            'reported_by' => $pelapor->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'AC Ruang Rapat Berisik',
            'description' => 'Bunyi getar keras.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'ai_priority' => Priority::Tinggi,
            'final_priority' => Priority::Sedang,
            'priority_set_at' => now(),
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now(),
        ]);

        TicketClaim::create([
            'ticket_id' => $claimedOpen->id,
            'technician_id' => $farhan->id,
            'status' => ClaimStatus::Pending,
            'created_at' => now(),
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
            'ai_priority' => Priority::Rendah,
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

        // Tab Tiket Terbuka: shows Terbuka + Ajukan Ambil Tiket, Diajukan Anda + Menunggu Persetujuan Admin, and never AI priority/rationale
        $this->actingAs($farhan)
            ->get('/technician/tickets?tab=terbuka')
            ->assertOk()
            ->assertSee('Tiket & Tugas')
            ->assertSee('Proyektor Ruang Meeting Mati')
            ->assertSee('Belum ditetapkan')
            ->assertSee('Terbuka')
            ->assertSee('Ajukan Ambil Tiket')
            ->assertSee('AC Ruang Rapat Berisik')
            ->assertSee('Diajukan Anda')
            ->assertSee('Menunggu Persetujuan Admin')
            ->assertDontSee('Alasan AI rahasia yang tidak boleh dilihat teknisi.')
            ->assertDontSee('Kritis');

        // Tab Tugas Saya: master-detail shows complaint and read-only status label without AI recommendation
        $this->actingAs($farhan)
            ->get("/technician/tickets?tab=tugas-saya&ticket={$myTask->id}")
            ->assertOk()
            ->assertSee('AC Ruang Server Bocor')
            ->assertSee('Keluhan Pelapor')
            ->assertSee('Air menetes deras di dekat rak switch utama.')
            ->assertSee('Status Pekerjaan')
            ->assertSee('Dalam Pengerjaan')
            ->assertSee('Prioritas Final: Kritis')
            ->assertDontSee('Rekomendasi Prioritas AI');
    }

    public function test_admin_ui_shows_ai_analysis_disabled_buttons_until_final_priority_is_set_and_workload(): void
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
            'ai_priority' => Priority::Kritis,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now(),
        ]);

        TicketAiAnalysis::create([
            'ticket_id' => $ticket->id,
            'provider' => 'openai',
            'model_name' => 'gpt-4o-mini',
            'recommended_priority' => Priority::Kritis,
            'rationale' => 'Risiko kebakaran listrik pada panel utama.',
            'processing_status' => 'success',
            'duration_ms' => 1400,
            'created_at' => now(),
        ]);

        TicketClaim::create([
            'ticket_id' => $ticket->id,
            'technician_id' => $farhan->id,
            'status' => ClaimStatus::Pending,
            'created_at' => now(),
        ]);

        // Tab Semua Tiket: shows pending claim indicator and AI priority badge
        $this->actingAs($admin)
            ->get('/admin/tickets?tab=semua')
            ->assertOk()
            ->assertSee('Semua Tiket Laporan')
            ->assertSee('1 pengaju menunggu')
            ->assertSee('AI: Kritis')
            ->assertSee('Tinjau & Tugaskan');

        // Tab Permintaan Teknisi: shows workload and disabled Setujui sebagai Teknisi with required notice
        $this->actingAs($admin)
            ->get('/admin/tickets?tab=permintaan')
            ->assertOk()
            ->assertSee('Beban: 1 tugas aktif')
            ->assertSee('Setujui sebagai Teknisi')
            ->assertSee('Tetapkan prioritas final terlebih dahulu')
            ->assertSee('disabled');

        // Detail Tiket: shows AI analysis + rationale, manual assign disabled, and NO Setujui sebagai Teknisi button
        $this->actingAs($admin)
            ->get("/admin/tickets/{$ticket->id}")
            ->assertOk()
            ->assertSee('Rekomendasi Prioritas AI')
            ->assertSee('Risiko kebakaran listrik pada panel utama.')
            ->assertSee('Simpan Prioritas Final')
            ->assertSee('Tugaskan Teknisi')
            ->assertSee('Tetapkan prioritas final terlebih dahulu')
            ->assertDontSee('Setujui sebagai Teknisi');
    }
}
