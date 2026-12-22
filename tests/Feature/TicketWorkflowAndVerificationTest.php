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

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0101',
            'reported_by' => $pelapor->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'Lampu Koridor Sayap Barat Berkedip',
            'description' => 'Lampu TL di koridor berkedip sejak pagi.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'ai_priority' => Priority::Sedang,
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

        return [$admin, $budi, $otherTech, $pelapor, $ticket, $assignment];
    }

    public function test_technician_can_save_work_log_and_request_verification_requires_action_and_result(): void
    {
        [, $budi, $otherTech, $pelapor, $ticket] = $this->seedContext();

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

        // Technician card shows 'Menunggu Admin' when status is MenungguVerifikasi
        $this->actingAs($budi)
            ->get("/technician/tickets?tab=tugas-saya&ticket={$ticket->id}")
            ->assertOk()
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Menunggu Admin');
    }

    public function test_admin_can_return_ticket_only_with_reason_and_technician_sees_return_note(): void
    {
        [$admin, $budi, , , $ticket, $assignment] = $this->seedContext();

        // Move ticket to MenungguVerifikasi first
        $this->actingAs($budi)
            ->post("/technician/tickets/{$ticket->id}/request-verification", [
                'work_description' => 'Mengganti 1 lampu TL.',
                'result' => 'Lampu menyala.',
            ]);

        // Admin verification page shows count badge and work note
        $this->actingAs($admin)
            ->get('/admin/verifications')
            ->assertOk()
            ->assertSee('Verifikasi Penyelesaian Tiket')
            ->assertSee('1 Menunggu Verifikasi')
            ->assertSee('Mengganti 1 lampu TL.')
            ->assertSee('Kembalikan ke Pengerjaan')
            ->assertSee('Verifikasi & Tandai Selesai');

        // UAT-14: Return without reason -> validation error
        $this->actingAs($admin)
            ->from('/admin/verifications')
            ->post("/admin/tickets/{$ticket->id}/verify", [
                'decision' => 'kembalikan',
                'note' => '   ',
            ])
            ->assertRedirect('/admin/verifications')
            ->assertSessionHasErrors('note');

        $this->assertSame(TicketStatus::MenungguVerifikasi, $ticket->refresh()->status);

        // UAT-14: Return with reason -> status reverts to DalamPengerjaan, note saved, assignment remains active
        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->id}/verify", [
                'decision' => 'kembalikan',
                'note' => 'Lampu ujung koridor masih redup, mohon cek ballast ulang.',
            ])
            ->assertRedirect(route('admin.verifications.index'));

        $ticket->refresh();
        $assignment->refresh();

        $this->assertSame(TicketStatus::DalamPengerjaan, $ticket->status);
        $this->assertNull($ticket->completed_at);
        $this->assertNull($assignment->ended_at);
        $this->assertDatabaseHas('ticket_status_logs', [
            'ticket_id' => $ticket->id,
            'from_status' => TicketStatus::MenungguVerifikasi->value,
            'to_status' => TicketStatus::DalamPengerjaan->value,
            'changed_by' => $admin->id,
            'note' => 'Lampu ujung koridor masih redup, mohon cek ballast ulang.',
        ]);

        // Technician sees return reason in Tugas Saya detail panel and form is active again
        $this->actingAs($budi)
            ->get("/technician/tickets?tab=tugas-saya&ticket={$ticket->id}")
            ->assertOk()
            ->assertSee('Dikembalikan oleh Admin untuk Perbaikan Lanjutan')
            ->assertSee('Lampu ujung koridor masih redup, mohon cek ballast ulang.')
            ->assertSee('Simpan Catatan Progres')
            ->assertSee('Ajukan Verifikasi Selesai');
    }

    public function test_admin_can_verify_and_complete_ticket_setting_completed_at_and_ended_at(): void
    {
        [$admin, $budi, , , $ticket, $assignment] = $this->seedContext();

        // Non-admin cannot access verification routes
        $this->actingAs($budi)->get('/admin/verifications')->assertForbidden();
        $this->actingAs($budi)->post("/admin/tickets/{$ticket->id}/verify", ['decision' => 'selesai'])->assertForbidden();

        // Technician submits for verification
        $this->actingAs($budi)
            ->post("/technician/tickets/{$ticket->id}/request-verification", [
                'work_description' => 'Mengganti ballast dan kedua lampu TL.',
                'result' => 'Seluruh lampu koridor menyala stabil.',
            ]);

        // Admin approves verification
        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->id}/verify", [
                'decision' => 'selesai',
            ])
            ->assertRedirect(route('admin.verifications.index'));

        $ticket->refresh();
        $assignment->refresh();

        $this->assertSame(TicketStatus::Selesai, $ticket->status);
        $this->assertNotNull($ticket->completed_at);
        $this->assertNotNull($assignment->ended_at);
        $this->assertDatabaseHas('ticket_status_logs', [
            'ticket_id' => $ticket->id,
            'from_status' => TicketStatus::MenungguVerifikasi->value,
            'to_status' => TicketStatus::Selesai->value,
            'changed_by' => $admin->id,
        ]);

        // After completion, verification queue is empty
        $this->actingAs($admin)
            ->get('/admin/verifications')
            ->assertOk()
            ->assertSee('0 Menunggu Verifikasi')
            ->assertSee('Tidak ada tiket yang menunggu verifikasi');
    }

    public function test_workflow_service_enforces_allowed_transitions_and_return_reason(): void
    {
        [$admin, , , , $ticket] = $this->seedContext();
        $service = app(TicketWorkflowService::class);

        // Invalid direct transition: DalamPengerjaan -> Selesai
        try {
            $service->transitionStatus($ticket, TicketStatus::Selesai, $admin);
            $this->fail('Expected HttpException for disallowed transition.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }

        // Transition to MenungguVerifikasi then try returning without note directly via service
        $service->transitionStatus($ticket, TicketStatus::MenungguVerifikasi, $admin, 'Siap dicek.');

        $this->expectException(ValidationException::class);
        $service->transitionStatus($ticket, TicketStatus::DalamPengerjaan, $admin, '   ');
    }
}
