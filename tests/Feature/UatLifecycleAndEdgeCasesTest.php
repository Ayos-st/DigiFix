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
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UatLifecycleAndEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_uat_03_deactivated_employee_preserves_ticket_history_and_cannot_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'ilham@digision.id')->firstOrFail();
        $fikri = User::where('email', 'fikri@digision.id')->firstOrFail();
        $category = TicketCategory::firstOrFail();
        $location = Location::firstOrFail();

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0901',
            'reported_by' => $fikri->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'Lampu Ruang Keuangan Padam',
            'description' => 'Dua lampu mati.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now(),
        ]);

        // Admin deactivates Fikri
        $this->actingAs($admin)
            ->put("/admin/employees/{$fikri->id}", [
                'employee_code' => $fikri->employee_code,
                'name' => $fikri->name,
                'email' => $fikri->email,
                'password' => '',
                'role' => $fikri->role->value,
                'division_id' => $fikri->division_id,
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.employees.index'));

        $this->assertFalse($fikri->refresh()->is_active);

        // Old ticket history remains intact and visible to Admin
        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'reported_by' => $fikri->id,
            'ticket_number' => 'TKT-2026-0901',
        ]);

        $this->actingAs($admin)
            ->get("/admin/tickets/{$ticket->id}")
            ->assertOk()
            ->assertSee('TKT-2026-0901')
            ->assertSee('Fikri');
        $this->post('/logout');
        // Deactivated account cannot log in
        $this->from('/login')
            ->post('/login', [
                'email' => $fikri->email,
                'password' => 'fikri123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_uat_06_ai_timeout_allows_manual_priority_and_assignment_by_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        config([
            'digifix.ai.provider' => 'gemini',
            'digifix.ai.model' => 'gemini-3.5-flash-lite',
            'digifix.ai.api_key' => 'fake-key',
            'digifix.ai.timeout_seconds' => 8,
        ]);

        Http::fake(function () {
            throw new ConnectionException('Connection timed out after 8000 milliseconds');
        });

        $admin = User::where('email', 'ilham@digision.id')->firstOrFail();
        $tinto = User::where('email', 'tinto@digision.id')->firstOrFail();
        $fikri = User::where('email', 'fikri@digision.id')->firstOrFail();
        $category = TicketCategory::where('name', 'Plumbing/Sanitasi')->firstOrFail();
        $location = Location::firstOrFail();

        $this->actingAs($fikri)
            ->post('/tickets', [
                'title' => 'Pipa Pantry Bocor Deras',
                'description' => 'Air menggenangi lantai pantry.',
                'category_id' => $category->id,
                'location_id' => $location->id,
                'impact' => 'Tinggi',
                'safety_risk' => '0',
            ])
            ->assertRedirect(route('tickets.index'));

        $ticket = Ticket::where('title', 'Pipa Pantry Bocor Deras')->firstOrFail();
        $this->assertNull($ticket->ai_priority);
        $this->assertSame('timeout', $ticket->latestAiAnalysis->processing_status);

        // Admin sets final priority manually without override reason because ai_priority is null
        $this->actingAs($admin)
            ->patch("/admin/tickets/{$ticket->id}/priority", [
                'final_priority' => Priority::Tinggi->value,
                'priority_override_reason' => '',
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame(Priority::Tinggi, $ticket->final_priority);
        $this->assertNotNull($ticket->priority_set_at);

        // Admin assigns Tinto manually
        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->id}/assign", [
                'technician_id' => $tinto->id,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $this->assertSame(TicketStatus::DalamPengerjaan, $ticket->refresh()->status);
    }

    public function test_uat_09_and_uat_17_manual_assign_auto_rejects_pending_claims_and_approve_succeeds_after_priority_set(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'ilham@digision.id')->firstOrFail();
        $farhan = User::where('email', 'farhan@digision.id')->firstOrFail();
        $tinto = User::where('email', 'tinto@digision.id')->firstOrFail();
        $fikri = User::where('email', 'fikri@digision.id')->firstOrFail();
        $category = TicketCategory::firstOrFail();
        $location = Location::firstOrFail();

        // Ticket A for UAT-17: 422 before final_priority, then succeeds after final_priority is set
        $ticketA = Ticket::create([
            'ticket_number' => 'TKT-2026-0910',
            'reported_by' => $fikri->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'AC Ruang Rapat Mati',
            'description' => 'Tidak menyala.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'ai_priority' => Priority::Tinggi,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now(),
        ]);

        $claimA = TicketClaim::create([
            'ticket_id' => $ticketA->id,
            'technician_id' => $farhan->id,
            'status' => ClaimStatus::Pending,
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/claims/{$claimA->id}/approve")
            ->assertStatus(422)
            ->assertSee('Tetapkan prioritas final terlebih dahulu');

        $this->actingAs($admin)
            ->patch("/admin/tickets/{$ticketA->id}/priority", [
                'final_priority' => Priority::Tinggi->value,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticketA));

        $this->actingAs($admin)
            ->post("/admin/claims/{$claimA->id}/approve")
            ->assertRedirect(route('admin.tickets.index', ['tab' => 'permintaan']));

        $this->assertSame(ClaimStatus::Approved, $claimA->refresh()->status);
        $this->assertSame(TicketStatus::DalamPengerjaan, $ticketA->refresh()->status);

        // Ticket B for UAT-09: manual assign rejects existing pending claims
        $ticketB = Ticket::create([
            'ticket_number' => 'TKT-2026-0911',
            'reported_by' => $fikri->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'Engsel Pintu Ruang Rapat B Longgar',
            'description' => 'Pintu susah ditutup.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'priority_set_at' => now(),
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now(),
        ]);

        $farhanClaimB = TicketClaim::create([
            'ticket_id' => $ticketB->id,
            'technician_id' => $farhan->id,
            'status' => ClaimStatus::Pending,
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticketB->id}/assign", [
                'technician_id' => $tinto->id,
                'notes' => 'Ditugaskan langsung sesuai spesialisasi furnitur.',
            ])
            ->assertRedirect(route('admin.tickets.show', $ticketB));

        $this->assertSame(ClaimStatus::Rejected, $farhanClaimB->refresh()->status);
        $this->assertSame(TicketStatus::DalamPengerjaan, $ticketB->refresh()->status);
        $this->assertDatabaseHas('ticket_assignments', [
            'ticket_id' => $ticketB->id,
            'technician_id' => $tinto->id,
            'ended_at' => null,
        ]);
    }

    public function test_end_to_end_demo_lifecycle_from_report_to_feedback_and_dashboards(): void
    {
        $this->seed(DatabaseSeeder::class);

        config([
            'digifix.ai.provider' => 'gemini',
            'digifix.ai.model' => 'gemini-3.5-flash-lite',
            'digifix.ai.api_key' => 'demo-key',
            'digifix.ai.timeout_seconds' => 8,
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'priority' => 'Kritis',
                            'rationale' => 'Risiko korsleting pada ruang server.',
                        ]),
                    ]]],
                ]],
            ], 200),
        ]);

        $ilham = User::where('email', 'ilham@digision.id')->firstOrFail();
        $farhan = User::where('email', 'farhan@digision.id')->firstOrFail();
        $tinto = User::where('email', 'tinto@digision.id')->firstOrFail();
        $fikri = User::where('email', 'fikri@digision.id')->firstOrFail();
        $category = TicketCategory::where('name', 'IT & Perangkat')->firstOrFail();
        $location = Location::where('name', 'Ruang Server Lt. 2')->firstOrFail();

        // 1. Fikri creates ticket
        $this->actingAs($fikri)
            ->post('/tickets', [
                'title' => 'Switch Utama Ruang Server Putus',
                'description' => 'Lampu indikator switch mati total.',
                'category_id' => $category->id,
                'location_id' => $location->id,
                'impact' => 'Tinggi',
                'safety_risk' => '1',
            ])
            ->assertRedirect(route('tickets.index'));

        $ticket = Ticket::firstOrFail();
        $this->assertSame(Priority::Kritis, $ticket->ai_priority);
        $this->assertSame(TicketStatus::MenungguPenugasan, $ticket->status);

        // 2. Farhan & Tinto claim the ticket
        $this->actingAs($farhan)->post("/technician/tickets/{$ticket->id}/claims")->assertRedirect();
        $this->actingAs($tinto)->post("/technician/tickets/{$ticket->id}/claims")->assertRedirect();

        $tintoClaim = TicketClaim::where('ticket_id', $ticket->id)
            ->where('technician_id', $tinto->id)
            ->firstOrFail();
        $farhanClaim = TicketClaim::where('ticket_id', $ticket->id)
            ->where('technician_id', $farhan->id)
            ->firstOrFail();

        // 3. Ilham sets final_priority and approves Tinto
        $this->actingAs($ilham)
            ->patch("/admin/tickets/{$ticket->id}/priority", [
                'final_priority' => Priority::Kritis->value,
            ])
            ->assertRedirect();

        $this->actingAs($ilham)
            ->post("/admin/claims/{$tintoClaim->id}/approve")
            ->assertRedirect();

        $this->assertSame(ClaimStatus::Approved, $tintoClaim->refresh()->status);
        $this->assertSame(ClaimStatus::Rejected, $farhanClaim->refresh()->status);
        $this->assertSame(TicketStatus::DalamPengerjaan, $ticket->refresh()->status);

        // 4. Tinto logs work and requests verification
        $this->actingAs($tinto)
            ->post("/technician/tickets/{$ticket->id}/request-verification", [
                'work_description' => 'Mengganti adaptor power switch dan merapikan kabel uplink.',
                'result' => 'Switch kembali online dan seluruh koneksi LAN normal.',
            ])
            ->assertRedirect();

        $this->assertSame(TicketStatus::MenungguVerifikasi, $ticket->refresh()->status);

        // 5. Ilham verifies and completes the ticket
        $this->actingAs($ilham)
            ->post("/admin/tickets/{$ticket->id}/verify", [
                'decision' => 'selesai',
            ])
            ->assertRedirect(route('admin.verifications.index'));

        $ticket->refresh();
        $this->assertSame(TicketStatus::Selesai, $ticket->status);
        $this->assertNotNull($ticket->completed_at);

        // 6. Fikri submits 4-aspect feedback
        $this->actingAs($fikri)
            ->post("/tickets/{$ticket->id}/feedback", [
                'rating_response_time' => 5,
                'rating_quality' => 5,
                'rating_technician' => 5,
                'rating_communication' => 4,
                'comment' => 'Penanganan cepat dan sangat komunikatif.',
            ])
            ->assertRedirect(route('feedback.index', ['ticket' => $ticket->id]));

        // 7. Dashboards & Analytics reflect the completed lifecycle accurately
        $this->actingAs($ilham)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('4,8')
            ->assertSee('Akurasi persetujuan rekomendasi AI oleh Admin: 100%');

        $this->actingAs($ilham)
            ->get('/admin/analytics')
            ->assertOk()
            ->assertSee('4,8')
            ->assertSee('100% tingkat partisipasi pelapor')
            ->assertSee('Penanganan cepat dan sangat komunikatif.');

        $this->actingAs($tinto)
            ->get('/technician/dashboard')
            ->assertOk()
            ->assertSee('4,8')
            ->assertSee('IT & Perangkat');

        $this->actingAs($tinto)
            ->get('/technician/history')
            ->assertOk()
            ->assertSee('Switch Utama Ruang Server Putus')
            ->assertSee('4,8 / 5');
    }
}
