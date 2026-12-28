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
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TicketWorkflowAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function seedContext(): array
    {
        $division = Division::create([
            'division_code' => 'DIV-OPR',
            'name' => 'Operasional & Sarana',
            'is_active' => true,
        ]);

        $category = TicketCategory::create([
            'name' => 'Listrik & Penerangan',
            'is_active' => true,
        ]);

        $location = Location::create([
            'name' => 'Sayap Barat Lt. 1',
            'building' => 'Gedung Utama',
            'floor' => 'Lt. 1',
            'is_active' => true,
        ]);

        $admin = User::factory()->admin()->create(['division_id' => $division->id]);
        $budi = User::factory()->teknisi()->create([
            'name' => 'Budi Santoso',
            'division_id' => $division->id,
            'specialization' => 'Listrik & AC',
        ]);
        $otherTech = User::factory()->teknisi()->create([
            'name' => 'Dedi Wijaya',
            'division_id' => $division->id,
        ]);
        $pelapor = User::factory()->pelapor()->create(['division_id' => $division->id]);
        $otherPelapor = User::factory()->pelapor()->create(['division_id' => $division->id]);

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0101',
            'reported_by' => $pelapor->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'Lampu Koridor Sayap Barat Berkedip',
            'description' => 'Lampu TL di koridor berkedip sejak pagi.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'priority_set_at' => now(),
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => now()->subHours(2),
        ]);

        $assignment = TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'technician_id' => $budi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subHour(),
        ]);

        return [$admin, $budi, $otherTech, $pelapor, $otherPelapor, $ticket, $assignment];
    }

    public function test_technician_can_save_work_log_and_request_verification_requires_action_and_result(): void
    {
        [, $budi, $otherTech, $pelapor, , $ticket] = $this->seedContext();

        // Request verification without work logs or input -> rejected with validation error
        $this->actingAs($budi)
            ->from("/technician/tickets?tab=tugas-saya&ticket={$ticket->id}")
            ->post("/technician/tickets/{$ticket->id}/request-verification", [
                'work_description' => '',
                'result' => '',
            ])
            ->assertRedirect("/technician/tickets?tab=tugas-saya&ticket={$ticket->id}")
            ->assertSessionHasErrors(['work_description', 'result']);

        $this->assertSame(TicketStatus::DalamPengerjaan, $ticket->refresh()->status);

        // Save progress note with work_description only (stays DalamPengerjaan)
        $this->actingAs($budi)
            ->post("/technician/tickets/{$ticket->id}/work-logs", [
                'work_description' => 'Memeriksa ballast dan dudukan lampu TL.',
                'result' => '',
            ])
            ->assertRedirect(route('technician.tickets.index', ['tab' => 'tugas-saya', 'ticket' => $ticket->id]));

        $this->assertDatabaseHas('ticket_work_logs', [
            'ticket_id' => $ticket->id,
            'technician_id' => $budi->id,
            'work_description' => 'Memeriksa ballast dan dudukan lampu TL.',
            'result' => null,
        ]);
        $this->assertSame(TicketStatus::DalamPengerjaan, $ticket->refresh()->status);

        // Request verification with work_description but missing result -> fails validation
        $this->actingAs($budi)
            ->from("/technician/tickets?tab=tugas-saya&ticket={$ticket->id}")
            ->post("/technician/tickets/{$ticket->id}/request-verification", [
                'work_description' => 'Mengganti ballast baru.',
                'result' => '',
            ])
            ->assertRedirect("/technician/tickets?tab=tugas-saya&ticket={$ticket->id}")
            ->assertSessionHasErrors('result');

        // Other technician and reporter are forbidden
        $this->actingAs($otherTech)
            ->post("/technician/tickets/{$ticket->id}/work-logs", ['work_description' => 'Test'])
            ->assertForbidden();
        $this->actingAs($pelapor)
            ->post("/technician/tickets/{$ticket->id}/request-verification")
            ->assertForbidden();

        // Request verification with both action and result -> succeeds
        $this->actingAs($budi)
            ->post("/technician/tickets/{$ticket->id}/request-verification", [
                'work_description' => 'Mengganti ballast dan 2 lampu LED TL 18W.',
                'result' => 'Sudah diuji nyala 15 menit dan tidak lagi berkedip.',
            ])
            ->assertRedirect(route('technician.tickets.index', ['tab' => 'tugas-saya', 'ticket' => $ticket->id]));

        $this->assertSame(TicketStatus::MenungguVerifikasi, $ticket->refresh()->status);
        $this->assertDatabaseHas('ticket_work_logs', [
            'ticket_id' => $ticket->id,
            'work_description' => 'Mengganti ballast dan 2 lampu LED TL 18W.',
            'result' => 'Sudah diuji nyala 15 menit dan tidak lagi berkedip.',
        ]);
        $this->assertDatabaseHas('ticket_status_logs', [
            'ticket_id' => $ticket->id,
            'from_status' => TicketStatus::DalamPengerjaan->value,
            'to_status' => TicketStatus::MenungguVerifikasi->value,
            'changed_by' => $budi->id,
        ]);

        // Technician card shows 'Menunggu Verifikasi' (and never 'Menunggu Admin') when status is MenungguVerifikasi
        $this->actingAs($budi)
            ->get("/technician/tickets?tab=tugas-saya&ticket={$ticket->id}")
            ->assertOk()
            ->assertSee('Menunggu Verifikasi')
            ->assertDontSee('Menunggu Admin');
    }

    public function test_reporter_owner_can_return_ticket_only_with_reason_and_technician_sees_return_note(): void
    {
        [$admin, $budi, , $pelapor, $otherPelapor, $ticket, $assignment] = $this->seedContext();

        // Move ticket to MenungguVerifikasi first
        $this->actingAs($budi)
            ->post("/technician/tickets/{$ticket->id}/request-verification", [
                'work_description' => 'Mengganti 1 lampu TL.',
                'result' => 'Lampu menyala.',
            ]);

        // Reporter owner verification page shows count badge, action & result notes
        $this->actingAs($pelapor)
            ->get('/verifications')
            ->assertOk()
            ->assertSee('Verifikasi Penyelesaian Tiket')
            ->assertSee('1 Menunggu Verifikasi')
            ->assertSee('Mengganti 1 lampu TL.')
            ->assertSee('Lampu menyala.')
            ->assertSee('Kembalikan ke Pengerjaan')
            ->assertSee('Verifikasi & Tandai Selesai');

        // Other reporter cannot see this ticket in their verification queue and gets 403 when trying to return
        $this->actingAs($otherPelapor)
            ->get('/verifications')
            ->assertOk()
            ->assertDontSee($ticket->ticket_number);

        $this->actingAs($otherPelapor)
            ->post("/tickets/{$ticket->id}/verify", [
                'decision' => 'kembalikan',
                'note' => 'Alasan dari pelapor lain.',
            ])
            ->assertForbidden();

        // Admin gets 403 when attempting to return/verify on reporter route
        $this->actingAs($admin)
            ->post("/tickets/{$ticket->id}/verify", [
                'decision' => 'kembalikan',
                'note' => 'Alasan dari admin.',
            ])
            ->assertForbidden();

        // UAT-14: Reporter owner returns without reason -> validation error
        $this->actingAs($pelapor)
            ->from('/verifications')
            ->post("/tickets/{$ticket->id}/verify", [
                'decision' => 'kembalikan',
                'note' => '   ',
            ])
            ->assertRedirect('/verifications')
            ->assertSessionHasErrors('note');

        $this->assertSame(TicketStatus::MenungguVerifikasi, $ticket->refresh()->status);

        // UAT-14: Reporter owner returns with reason -> status reverts to DalamPengerjaan, note saved, assignment remains active
        $this->actingAs($pelapor)
            ->post("/tickets/{$ticket->id}/verify", [
                'decision' => 'kembalikan',
                'note' => 'Lampu ujung koridor masih redup, mohon cek ballast ulang.',
            ])
            ->assertRedirect(route('verifications.index'));

        $ticket->refresh();
        $assignment->refresh();

        $this->assertSame(TicketStatus::DalamPengerjaan, $ticket->status);
        $this->assertNull($ticket->completed_at);
        $this->assertNull($assignment->ended_at);
        $this->assertDatabaseHas('ticket_status_logs', [
            'ticket_id' => $ticket->id,
            'from_status' => TicketStatus::MenungguVerifikasi->value,
            'to_status' => TicketStatus::DalamPengerjaan->value,
            'changed_by' => $pelapor->id,
            'note' => 'Lampu ujung koridor masih redup, mohon cek ballast ulang.',
        ]);

        // Technician sees return reason in Tugas Saya detail panel and form is active again
        $this->actingAs($budi)
            ->get("/technician/tickets?tab=tugas-saya&ticket={$ticket->id}")
            ->assertOk()
            ->assertSee('Dikembalikan oleh Pelapor untuk Perbaikan Lanjutan')
            ->assertSee('Lampu ujung koridor masih redup, mohon cek ballast ulang.')
            ->assertSee('Simpan Catatan Progres')
            ->assertSee('Ajukan Verifikasi Selesai');
    }

    public function test_reporter_owner_can_verify_and_complete_ticket_while_other_reporter_and_admin_are_forbidden(): void
    {
        [$admin, $budi, , $pelapor, $otherPelapor, $ticket, $assignment] = $this->seedContext();

        // Technician submits for verification
        $this->actingAs($budi)
            ->post("/technician/tickets/{$ticket->id}/request-verification", [
                'work_description' => 'Mengganti ballast dan kedua lampu TL.',
                'result' => 'Seluruh lampu koridor menyala stabil.',
            ]);

        // Admin and Technician are forbidden from reporter verification routes
        $this->actingAs($admin)->get('/verifications')->assertForbidden();
        $this->actingAs($budi)->get('/verifications')->assertForbidden();
        $this->actingAs($admin)->post("/tickets/{$ticket->id}/verify", ['decision' => 'selesai'])->assertForbidden();
        $this->actingAs($budi)->post("/tickets/{$ticket->id}/verify", ['decision' => 'selesai'])->assertForbidden();
        $this->actingAs($otherPelapor)->post("/tickets/{$ticket->id}/verify", ['decision' => 'selesai'])->assertForbidden();

        // Reporter owner approves verification
        $this->actingAs($pelapor)
            ->post("/tickets/{$ticket->id}/verify", [
                'decision' => 'selesai',
            ])
            ->assertRedirect(route('verifications.index'));

        $ticket->refresh();
        $assignment->refresh();

        $this->assertSame(TicketStatus::Selesai, $ticket->status);
        $this->assertNotNull($ticket->completed_at);
        $this->assertNotNull($assignment->ended_at);
        $this->assertDatabaseHas('ticket_status_logs', [
            'ticket_id' => $ticket->id,
            'from_status' => TicketStatus::MenungguVerifikasi->value,
            'to_status' => TicketStatus::Selesai->value,
            'changed_by' => $pelapor->id,
        ]);

        // After completion, reporter verification queue is empty
        $this->actingAs($pelapor)
            ->get('/verifications')
            ->assertOk()
            ->assertSee('0 Menunggu Verifikasi')
            ->assertSee('Tidak ada tiket yang menunggu verifikasi');
    }

    public function test_workflow_service_enforces_allowed_transitions_and_return_reason(): void
    {
        [, , , $pelapor, , $ticket] = $this->seedContext();
        $service = app(TicketWorkflowService::class);

        // Invalid direct transition: DalamPengerjaan -> Selesai
        try {
            $service->transitionStatus($ticket, TicketStatus::Selesai, $pelapor);
            $this->fail('Expected HttpException for disallowed transition.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }

        // Transition to MenungguVerifikasi then try returning without note directly via service
        $service->transitionStatus($ticket, TicketStatus::MenungguVerifikasi, $pelapor, 'Siap dicek.');

        $this->expectException(ValidationException::class);
        $service->transitionStatus($ticket, TicketStatus::DalamPengerjaan, $pelapor, '   ');
    }

    public function test_verification_blocks_non_owner_non_reporter_inactive_owner_and_non_waiting_statuses(): void
    {
        [$admin, $budi, , $pelapor, $otherPelapor, $ticket] = $this->seedContext();
        $service = app(TicketWorkflowService::class);

        // Owner cannot verify while ticket is still DalamPengerjaan
        $this->actingAs($pelapor)
            ->post("/tickets/{$ticket->id}/verify", ['decision' => 'selesai'])
            ->assertForbidden();

        // Move ticket to MenungguVerifikasi
        $this->actingAs($budi)
            ->post("/technician/tickets/{$ticket->id}/request-verification", [
                'work_description' => 'Mengganti lampu koridor.',
                'result' => 'Menyala normal.',
            ]);

        // Service-level enforcement: admin, assigned technician, and another reporter are rejected with 403
        foreach ([$admin, $budi, $otherPelapor] as $unauthorizedActor) {
            try {
                $service->verifyTicket($ticket->fresh(), $unauthorizedActor, 'selesai');
                $this->fail('Expected 403 HttpException for unauthorized verifier.');
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }

        // Deactivated reporter owner cannot verify
        $pelapor->update(['is_active' => false]);
        try {
            $service->verifyTicket($ticket->fresh(), $pelapor->fresh(), 'selesai');
            $this->fail('Expected 403 HttpException for inactive reporter owner.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $pelapor->update(['is_active' => true]);

        // Complete ticket legitimately, then ensure it cannot be verified again
        $service->verifyTicket($ticket->fresh(), $pelapor->fresh(), 'selesai');
        $this->assertSame(TicketStatus::Selesai, $ticket->refresh()->status);

        $this->actingAs($pelapor)
            ->post("/tickets/{$ticket->id}/verify", ['decision' => 'selesai'])
            ->assertForbidden();

        try {
            $service->verifyTicket($ticket->fresh(), $pelapor->fresh(), 'selesai');
            $this->fail('Expected 422 HttpException when verifying an already completed ticket.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }
    }
}
