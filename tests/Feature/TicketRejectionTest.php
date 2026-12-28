<?php

namespace Tests\Feature;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Models\Division;
use App\Models\Feedback;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\DashboardMetricsService;
use App\Services\FeedbackAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class TicketRejectionTest extends TestCase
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
            'name' => 'Ruang Rapat A',
            'building' => 'Gedung Utama',
            'floor' => 'Lt. 2',
            'is_active' => true,
        ]);

        $admin = User::factory()->admin()->create([
            'name' => 'Ilham Admin',
            'division_id' => $division->id,
        ]);
        $farhan = User::factory()->teknisi()->create([
            'name' => 'Farhan Teknisi',
            'division_id' => $division->id,
            'specialization' => 'AC & Listrik',
        ]);
        $tinto = User::factory()->teknisi()->create([
            'name' => 'Tinto Teknisi',
            'division_id' => $division->id,
            'specialization' => 'IT & Jaringan',
        ]);
        $fikri = User::factory()->pelapor()->create([
            'name' => 'Fikri Pelapor',
            'division_id' => $division->id,
        ]);
        $otherPelapor = User::factory()->pelapor()->create([
            'name' => 'Nurul Pelapor',
            'division_id' => $division->id,
        ]);

        return [$admin, $farhan, $tinto, $fikri, $otherPelapor, $categoryAc, $categoryIt, $location];
    }

    public function test_non_admin_is_forbidden_from_rejecting_ticket(): void
    {
        [, $farhan, , $fikri, , $categoryAc, , $location] = $this->seedContext();

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0801',
            'reported_by' => $fikri->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'AC Ruang Rapat Tidak Dingin',
            'description' => 'Udara panas.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now(),
        ]);

        $this->actingAs($fikri)
            ->post("/admin/tickets/{$ticket->id}/reject", ['note' => 'Alasan tidak sah'])
            ->assertForbidden();

        $this->actingAs($farhan)
            ->post("/admin/tickets/{$ticket->id}/reject", ['note' => 'Alasan tidak sah'])
            ->assertForbidden();

        $this->assertSame(TicketStatus::MenungguPenugasan, $ticket->refresh()->status);
    }

    public function test_admin_cannot_reject_ticket_without_reason(): void
    {
        [$admin, , , $fikri, , $categoryAc, , $location] = $this->seedContext();

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0802',
            'reported_by' => $fikri->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'Laporan Duplikat',
            'description' => 'Sama dengan laporan lain.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now(),
        ]);

        $this->actingAs($admin)
            ->from("/admin/tickets/{$ticket->id}")
            ->post("/admin/tickets/{$ticket->id}/reject", [
                'note' => '   ',
            ])
            ->assertRedirect("/admin/tickets/{$ticket->id}")
            ->assertSessionHasErrors('note');

        $this->actingAs($admin)
            ->postJson("/admin/tickets/{$ticket->id}/reject", [
                'note' => '',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('note');

        $this->assertSame(TicketStatus::MenungguPenugasan, $ticket->refresh()->status);
    }

    public function test_admin_cannot_reject_ticket_in_menunggu_verifikasi_or_selesai_status(): void
    {
        [$admin, $farhan, , $fikri, , $categoryAc, , $location] = $this->seedContext();

        $waitingVerification = Ticket::create([
            'ticket_number' => 'TKT-2026-0803',
            'reported_by' => $fikri->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'Tiket Menunggu Verifikasi',
            'description' => 'Sudah dikerjakan.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'status' => TicketStatus::MenungguVerifikasi,
            'submitted_at' => now()->subHours(2),
        ]);

        TicketAssignment::create([
            'ticket_id' => $waitingVerification->id,
            'technician_id' => $farhan->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subHour(),
        ]);

        $completed = Ticket::create([
            'ticket_number' => 'TKT-2026-0804',
            'reported_by' => $fikri->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'Tiket Sudah Selesai',
            'description' => 'Selesai diperbaiki.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'status' => TicketStatus::Selesai,
            'submitted_at' => now()->subHours(3),
            'completed_at' => now()->subHour(),
        ]);

        // JSON requests get 422
        $this->actingAs($admin)
            ->postJson("/admin/tickets/{$waitingVerification->id}/reject", ['note' => 'Coba tolak'])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson("/admin/tickets/{$completed->id}/reject", ['note' => 'Coba tolak'])
            ->assertStatus(422);

        // Web requests redirect back with error flash and preserve status
        $this->actingAs($admin)
            ->post("/admin/tickets/{$waitingVerification->id}/reject", ['note' => 'Coba tolak'])
            ->assertRedirect(route('admin.tickets.show', $waitingVerification))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->post("/admin/tickets/{$completed->id}/reject", ['note' => 'Coba tolak'])
            ->assertRedirect(route('admin.tickets.show', $completed))
            ->assertSessionHas('error');

        $this->assertSame(TicketStatus::MenungguVerifikasi, $waitingVerification->refresh()->status);
        $this->assertSame(TicketStatus::Selesai, $completed->refresh()->status);

        // Reject button is not shown on detail page for non-rejectable statuses
        $this->actingAs($admin)
            ->get("/admin/tickets/{$waitingVerification->id}")
            ->assertOk()
            ->assertDontSee('Tolak Tiket');

        $this->actingAs($admin)
            ->get("/admin/tickets/{$completed->id}")
            ->assertOk()
            ->assertDontSee('Tolak Tiket');
    }

    public function test_admin_can_reject_open_and_in_progress_tickets_with_reason_and_close_active_assignment(): void
    {
        [$admin, $farhan, , $fikri, , $categoryAc, $categoryIt, $location] = $this->seedContext();

        $openTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0805',
            'reported_by' => $fikri->id,
            'category_id' => $categoryIt->id,
            'location_id' => $location->id,
            'title' => 'Permintaan Mouse Pribadi',
            'description' => 'Bukan fasilitas kantor.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now()->subHour(),
        ]);

        $inProgressTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0806',
            'reported_by' => $fikri->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'Pemasangan Unit AC Baru',
            'description' => 'Pengajuan pengadaan baru, bukan perbaikan.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'priority_set_at' => now()->subMinutes(30),
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => now()->subHours(2),
        ]);

        $assignment = TicketAssignment::create([
            'ticket_id' => $inProgressTicket->id,
            'technician_id' => $farhan->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subHour(),
            'ended_at' => null,
        ]);

        // Admin sees Tolak Tiket button on both detail pages
        $this->actingAs($admin)
            ->get("/admin/tickets/{$openTicket->id}")
            ->assertOk()
            ->assertSee('Tolak Tiket');

        // Reject open ticket
        $this->actingAs($admin)
            ->post("/admin/tickets/{$openTicket->id}/reject", [
                'note' => 'Laporan di luar cakupan perbaikan fasilitas perusahaan.',
            ])
            ->assertRedirect(route('admin.tickets.show', $openTicket))
            ->assertSessionHas('success');

        $openTicket->refresh();
        $this->assertSame(TicketStatus::Ditolak, $openTicket->status);
        $this->assertNull($openTicket->completed_at);
        $this->assertDatabaseHas('tickets', ['id' => $openTicket->id]);
        $this->assertDatabaseHas('ticket_status_logs', [
            'ticket_id' => $openTicket->id,
            'from_status' => TicketStatus::MenungguPenugasan->value,
            'to_status' => TicketStatus::Ditolak->value,
            'changed_by' => $admin->id,
            'note' => 'Laporan di luar cakupan perbaikan fasilitas perusahaan.',
        ]);

        // Reject in-progress ticket -> closes active assignment
        $this->actingAs($admin)
            ->post("/admin/tickets/{$inProgressTicket->id}/reject", [
                'note' => 'Permintaan pengadaan unit baru harus melalui form pengadaan aset.',
            ])
            ->assertRedirect(route('admin.tickets.show', $inProgressTicket))
            ->assertSessionHas('success');

        $inProgressTicket->refresh();
        $assignment->refresh();

        $this->assertSame(TicketStatus::Ditolak, $inProgressTicket->status);
        $this->assertNull($inProgressTicket->completed_at);
        $this->assertNotNull($assignment->ended_at);
        $this->assertDatabaseHas('ticket_status_logs', [
            'ticket_id' => $inProgressTicket->id,
            'from_status' => TicketStatus::DalamPengerjaan->value,
            'to_status' => TicketStatus::Ditolak->value,
            'changed_by' => $admin->id,
            'note' => 'Permintaan pengadaan unit baru harus melalui form pengadaan aset.',
        ]);

        // Ticket remains visible in Admin Semua Tiket & Pelapor Tiket Saya, and detail pages show Ditolak + reason
        $this->actingAs($admin)
            ->get('/admin/tickets')
            ->assertOk()
            ->assertSee($openTicket->ticket_number)
            ->assertSee($inProgressTicket->ticket_number)
            ->assertSee('Ditolak');

        $this->actingAs($admin)
            ->get('/admin/tickets?status=ditolak')
            ->assertOk()
            ->assertSee($openTicket->ticket_number)
            ->assertSee($inProgressTicket->ticket_number);

        $this->actingAs($admin)
            ->get("/admin/tickets/{$inProgressTicket->id}")
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('Permintaan pengadaan unit baru harus melalui form pengadaan aset.');

        $this->flushSession();

        $this->actingAs($fikri)
            ->get('/tickets')
            ->assertOk()
            ->assertSee($openTicket->ticket_number)
            ->assertSee($inProgressTicket->ticket_number)
            ->assertSee('Ditolak');

        $this->actingAs($fikri)
            ->get("/tickets/{$openTicket->id}")
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('Laporan di luar cakupan perbaikan fasilitas perusahaan.');

        $this->actingAs($fikri)
            ->get("/tickets/{$inProgressTicket->id}")
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('Permintaan pengadaan unit baru harus melalui form pengadaan aset.');
    }

    public function test_rejected_tickets_are_excluded_from_technician_lists_feedback_and_all_statistics(): void
    {
        [$admin, $farhan, , $fikri, , $categoryAc, $categoryIt, $location] = $this->seedContext();

        $baseTime = now()->startOfMonth()->addDay();

        // 1. Valid completed ticket (Respon Awal = 30 menit, Penyelesaian Total = 4 jam)
        $validDone = Ticket::create([
            'ticket_number' => 'TKT-2026-0810',
            'reported_by' => $fikri->id,
            'category_id' => $categoryIt->id,
            'location_id' => $location->id,
            'title' => 'Switch Lantai 1 Rusak',
            'description' => 'Port mati.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => Priority::Tinggi,
            'priority_set_at' => $baseTime->copy()->addMinutes(15),
            'status' => TicketStatus::Selesai,
            'submitted_at' => $baseTime,
            'completed_at' => $baseTime->copy()->addHours(4),
        ]);
        TicketAssignment::create([
            'ticket_id' => $validDone->id,
            'technician_id' => $farhan->id,
            'assigned_by' => $admin->id,
            'assigned_at' => $baseTime->copy()->addMinutes(30),
            'ended_at' => $baseTime->copy()->addHours(4),
        ]);
        Feedback::create([
            'ticket_id' => $validDone->id,
            'submitted_by' => $fikri->id,
            'rating_response_time' => 5,
            'rating_quality' => 5,
            'rating_technician' => 5,
            'rating_communication' => 5,
            'overall_rating' => 5.0,
            'submitted_at' => $baseTime->copy()->addHours(5),
        ]);

        // 2. Rejected ticket that was open (MenungguPenugasan -> Ditolak)
        $rejectedOpen = Ticket::create([
            'ticket_number' => 'TKT-2026-0811',
            'reported_by' => $fikri->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'Tiket Terbuka Ditolak',
            'description' => 'Bukan kerusakan.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => Priority::Kritis,
            'priority_set_at' => $baseTime->copy()->addMinutes(5),
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $baseTime,
        ]);
        $this->actingAs($admin)->post("/admin/tickets/{$rejectedOpen->id}/reject", [
            'note' => 'Tidak sesuai kategori fasilitas.',
        ]);

        // 3. Rejected ticket that was DalamPengerjaan (has assigned_at -> must NOT skew Respon Awal or Technician stats)
        $rejectedInProgress = Ticket::create([
            'ticket_number' => 'TKT-2026-0812',
            'reported_by' => $fikri->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'Tiket Dalam Pengerjaan Ditolak',
            'description' => 'Ditolak saat pengerjaan.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => Priority::Kritis,
            'priority_set_at' => $baseTime->copy()->addMinutes(10),
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => $baseTime,
        ]);
        TicketAssignment::create([
            'ticket_id' => $rejectedInProgress->id,
            'technician_id' => $farhan->id,
            'assigned_by' => $admin->id,
            'assigned_at' => $baseTime->copy()->addMinutes(300), // 300 mins - must NOT affect 30 mins avg!
        ]);
        $this->actingAs($admin)->post("/admin/tickets/{$rejectedInProgress->id}/reject", [
            'note' => 'Dibatalkan oleh divisi pemohon.',
        ]);

        $this->flushSession();

        // Excluded from Technician's Tiket Terbuka, Tugas Saya, and Riwayat Selesai
        $this->actingAs($farhan)
            ->get('/technician/tickets?tab=terbuka')
            ->assertOk()
            ->assertDontSee($rejectedOpen->ticket_number)
            ->assertDontSee($rejectedInProgress->ticket_number);

        $this->actingAs($farhan)
            ->get('/technician/tickets?tab=tugas-saya')
            ->assertOk()
            ->assertDontSee($rejectedInProgress->ticket_number);

        $this->actingAs($farhan)
            ->get('/technician/history')
            ->assertOk()
            ->assertSee($validDone->ticket_number)
            ->assertDontSee($rejectedOpen->ticket_number)
            ->assertDontSee($rejectedInProgress->ticket_number);

        // Excluded from Pelapor's Beri Feedback & sidebar pending_feedback badge (0)
        $this->actingAs($fikri)
            ->get('/feedback')
            ->assertOk()
            ->assertDontSee($rejectedOpen->ticket_number)
            ->assertDontSee($rejectedInProgress->ticket_number);

        $capturedSidebarCounts = null;
        View::composer('layouts.app', function ($view) use (&$capturedSidebarCounts): void {
            $capturedSidebarCounts = $view->getData()['sidebarCounts'] ?? null;
        });

        $this->actingAs($fikri)
            ->get('/tickets')
            ->assertOk()
            ->assertSee($rejectedOpen->ticket_number)
            ->assertSee($rejectedInProgress->ticket_number);

        $this->assertIsArray($capturedSidebarCounts);
        $this->assertSame(0, $capturedSidebarCounts['pending_feedback']);
        $this->assertSame(0, $capturedSidebarCounts['pending_verifications']);
        $this->assertSame(3, $capturedSidebarCounts['my_tickets']);

        $this->actingAs($fikri)
            ->post("/tickets/{$rejectedInProgress->id}/feedback", [
                'rating_response_time' => 5,
                'rating_quality' => 5,
                'rating_technician' => 5,
                'rating_communication' => 5,
            ])
            ->assertForbidden();

        // Excluded from Admin Dashboard, Respon Awal, Penyelesaian Total, Analytics, and Technician Dashboard
        $metricsService = app(DashboardMetricsService::class);
        $analyticsService = app(FeedbackAnalyticsService::class);

        $adminMetrics = $metricsService->getAdminMetrics('this_month');
        $this->assertSame(0, $adminMetrics['cards']['waiting_assignment']);
        $this->assertSame(0, $adminMetrics['cards']['in_progress']);
        $this->assertSame(0, $adminMetrics['cards']['waiting_verification']);
        $this->assertSame(1, $adminMetrics['total_period_tickets']); // Only $validDone!
        $this->assertSame(0, $adminMetrics['priority_composition'][Priority::Kritis->value]);
        $this->assertSame(1, $adminMetrics['priority_composition'][Priority::Tinggi->value]);
        $this->assertSame(30.0, $adminMetrics['avg_initial_response_minutes']); // Only $validDone (30 min), NOT (30+300)/2!
        $this->assertSame(4.0, $adminMetrics['avg_total_completion_hours']);

        $farhanWorkload = $adminMetrics['technicians_workload']->firstWhere('id', $farhan->id);
        $this->assertSame(0, $farhanWorkload['active_tasks_count']);
        $this->assertSame('Tersedia', $farhanWorkload['label']);

        $techMetrics = $metricsService->getTechnicianMetrics($farhan, 'this_month');
        $this->assertSame(1, $techMetrics['cards']['completed_count']);
        $this->assertSame(0, $techMetrics['cards']['active_tasks_count']);

        $satisfaction = $analyticsService->getSatisfactionAnalytics('this_month');
        $this->assertSame(1, $satisfaction['completed_tickets_count']);
        $this->assertSame(1, $satisfaction['total_feedbacks']);
        $this->assertSame(100.0, $satisfaction['participation_rate']);
    }

    public function test_technician_submitting_progress_or_verification_on_newly_rejected_ticket_gets_clear_error(): void
    {
        [$admin, $farhan, , $fikri, , $categoryAc, , $location] = $this->seedContext();

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0820',
            'reported_by' => $fikri->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'AC Ruang Rapat Berisik',
            'description' => 'Unit bergetar.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => now()->subHour(),
        ]);

        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'technician_id' => $farhan->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subMinutes(30),
        ]);

        // Technician opens Tugas Saya form while ticket is DalamPengerjaan
        $this->actingAs($farhan)
            ->get("/technician/tickets?tab=tugas-saya&ticket={$ticket->id}")
            ->assertOk()
            ->assertSee('Simpan Catatan Progres');

        // Meanwhile Admin rejects the ticket
        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->id}/reject", [
                'note' => 'Ruangan sedang direnovasi, perbaikan dibatalkan.',
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $this->flushSession();

        // Technician submits progress note on the stale form -> clean redirect with clear error (not 500 or 403)
        $this->actingAs($farhan)
            ->post("/technician/tickets/{$ticket->id}/work-logs", [
                'work_description' => 'Cek kompresor AC.',
                'result' => '',
            ])
            ->assertRedirect(route('technician.tickets.index', ['tab' => 'tugas-saya']))
            ->assertSessionHas('error', "Tiket {$ticket->ticket_number} telah ditolak oleh Admin, sehingga catatan progres tidak dapat disimpan.");

        // Technician submits verification request on the stale form -> clean redirect with clear error (not 500 or 403)
        $this->actingAs($farhan)
            ->post("/technician/tickets/{$ticket->id}/request-verification", [
                'work_description' => 'Selesai cek kompresor.',
                'result' => 'Normal.',
            ])
            ->assertRedirect(route('technician.tickets.index', ['tab' => 'tugas-saya']))
            ->assertSessionHas('error', "Tiket {$ticket->ticket_number} telah ditolak oleh Admin, sehingga pengajuan verifikasi tidak dapat diproses.");

        // JSON requests get 422 with clear error message
        $this->actingAs($farhan)
            ->postJson("/technician/tickets/{$ticket->id}/work-logs", [
                'work_description' => 'Cek kompresor AC.',
            ])
            ->assertStatus(422)
            ->assertJsonFragment([
                'message' => "Tiket {$ticket->ticket_number} telah ditolak oleh Admin, sehingga catatan progres tidak dapat disimpan.",
            ]);

        $this->assertDatabaseCount('ticket_work_logs', 0);
        $this->assertSame(TicketStatus::Ditolak, $ticket->refresh()->status);
    }

    public function test_migration_handles_sqlite_check_constraint_and_rollback_safely(): void
    {
        $migration = require database_path('migrations/2026_12_23_000003_add_ditolak_status_to_tickets_table.php');

        // Run down() and up() cleanly on current SQLite schema
        $migration->down();
        $migration->up();

        // Also test SQLite CHECK constraint upgrade & rollback path directly
        DB::statement('PRAGMA foreign_keys = OFF');
        DB::statement('DROP TABLE IF EXISTS "_tickets_check_backup"');
        DB::statement('ALTER TABLE "tickets" RENAME TO "_tickets_check_backup"');
        DB::statement(<<<'SQL'
            CREATE TABLE "tickets" (
                "id" integer primary key autoincrement not null,
                "ticket_number" varchar not null,
                "reported_by" integer not null,
                "category_id" integer not null,
                "location_id" integer not null,
                "asset_name" varchar,
                "title" varchar not null,
                "description" text not null,
                "impact" varchar not null,
                "safety_risk" tinyint(1) not null default '0',
                "final_priority" varchar,
                "priority_set_at" datetime,
                "status" varchar check ("status" in ('menunggu_penugasan', 'dalam_pengerjaan', 'menunggu_verifikasi', 'selesai')) not null default 'menunggu_penugasan',
                "submitted_at" datetime not null default CURRENT_TIMESTAMP,
                "completed_at" datetime,
                "created_at" datetime,
                "updated_at" datetime
            )
        SQL);
        DB::statement('PRAGMA foreign_keys = ON');

        $migration->up();

        $tableSql = (string) DB::table('sqlite_master')
            ->where('type', 'table')
            ->where('name', 'tickets')
            ->value('sql');
        $this->assertStringContainsString("'ditolak'", $tableSql);

        // Inserting a ticket with status 'ditolak' succeeds under CHECK constraint
        DB::table('tickets')->insert([
            'ticket_number' => 'TKT-2026-9999',
            'reported_by' => 1,
            'category_id' => 1,
            'location_id' => 1,
            'title' => 'Check constraint test',
            'description' => 'Test',
            'impact' => 'Rendah',
            'safety_risk' => 0,
            'status' => 'ditolak',
        ]);

        // Safe down() resets 'ditolak' rows and removes 'ditolak' from CHECK constraint
        $migration->down();
        $rolledBackSql = (string) DB::table('sqlite_master')
            ->where('type', 'table')
            ->where('name', 'tickets')
            ->value('sql');
        $this->assertStringNotContainsString("'ditolak'", $rolledBackSql);
        $this->assertSame('menunggu_penugasan', DB::table('tickets')->where('ticket_number', 'TKT-2026-9999')->value('status'));
    }

    public function test_rejected_ticket_cannot_be_rejected_again_taken_assigned_or_verified(): void
    {
        [$admin, $farhan, , $fikri, , $categoryAc, , $location] = $this->seedContext();

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0830',
            'reported_by' => $fikri->id,
            'category_id' => $categoryAc->id,
            'location_id' => $location->id,
            'title' => 'Laporan Tidak Valid',
            'description' => 'Bukan aset perusahaan.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => now(),
        ]);

        // Admin rejects the ticket
        $this->actingAs($admin)
            ->post("/admin/tickets/{$ticket->id}/reject", [
                'note' => 'Aset milik vendor eksternal, bukan fasilitas perusahaan.',
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $this->assertSame(TicketStatus::Ditolak, $ticket->refresh()->status);

        // Admin cannot reject an already rejected ticket and Tolak Tiket button is hidden
        $this->actingAs($admin)
            ->get("/admin/tickets/{$ticket->id}")
            ->assertOk()
            ->assertDontSee('Tolak Tiket');

        $this->actingAs($admin)
            ->postJson("/admin/tickets/{$ticket->id}/reject", ['note' => 'Tolak ulang'])
            ->assertStatus(422);

        // Admin cannot manually assign a rejected ticket
        $this->actingAs($admin)
            ->postJson("/admin/tickets/{$ticket->id}/assign", ['technician_id' => $farhan->id])
            ->assertStatus(422);

        // Technician trying to take a newly rejected ticket gets clear rejected message
        $this->actingAs($farhan)
            ->post("/technician/tickets/{$ticket->id}/take")
            ->assertRedirect(route('technician.tickets.index', ['tab' => 'terbuka']))
            ->assertSessionHas('error', "Tiket {$ticket->ticket_number} telah ditolak oleh Admin sehingga tidak dapat diambil atau ditugaskan.");

        $this->actingAs($farhan)
            ->postJson("/technician/tickets/{$ticket->id}/take")
            ->assertStatus(422);

        // Reporter owner cannot verify a rejected ticket
        $this->actingAs($fikri)
            ->post("/tickets/{$ticket->id}/verify", ['decision' => 'selesai'])
            ->assertForbidden();
    }
}
