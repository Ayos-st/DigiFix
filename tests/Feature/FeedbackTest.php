<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Models\Division;
use App\Models\Feedback;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketCategory;
use App\Models\TicketClaim;
use App\Models\User;
use App\Services\DashboardMetricsService;
use App\Services\FeedbackAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function seedContext(): array
    {
        $division = Division::create([
            'division_code' => 'DIV-KEU',
            'name' => 'Divisi Keuangan',
            'is_active' => true,
        ]);

        $categoryPlumbing = TicketCategory::create([
            'name' => 'Plumbing/Sanitasi',
            'is_active' => true,
        ]);

        $categoryIt = TicketCategory::create([
            'name' => 'IT & Perangkat',
            'is_active' => true,
        ]);

        $location = Location::create([
            'name' => 'Pantry Lt. 2',
            'building' => 'Gedung Utama',
            'floor' => 'Lt. 2',
            'is_active' => true,
        ]);

        $admin = User::factory()->admin()->create(['division_id' => $division->id]);
        $dedi = User::factory()->teknisi()->create([
            'name' => 'Dedi Wijaya',
            'division_id' => $division->id,
            'specialization' => 'Umum & Sanitasi',
        ]);
        $budi = User::factory()->teknisi()->create([
            'name' => 'Budi Santoso',
            'division_id' => $division->id,
            'specialization' => 'IT & Listrik',
        ]);
        $siti = User::factory()->pelapor()->create([
            'name' => 'Siti Aminah',
            'division_id' => $division->id,
        ]);
        $otherPelapor = User::factory()->pelapor()->create([
            'name' => 'Rina Marlina',
            'division_id' => $division->id,
        ]);

        return [$admin, $dedi, $budi, $siti, $otherPelapor, $categoryPlumbing, $categoryIt, $location];
    }

    public function test_reporter_can_submit_4_aspect_feedback_and_overall_rating_is_calculated_on_server(): void
    {
        [$admin, $dedi, , $siti, , $categoryPlumbing, $categoryIt, $location] = $this->seedContext();

        $pendingTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0039',
            'reported_by' => $siti->id,
            'category_id' => $categoryPlumbing->id,
            'location_id' => $location->id,
            'title' => 'Keran Wastafel Pantry Lt. 2 Rusak',
            'description' => 'Air bocor terus menerus.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Rendah,
            'status' => TicketStatus::Selesai,
            'submitted_at' => now()->subHours(5),
            'completed_at' => now()->subHour(),
        ]);

        TicketAssignment::create([
            'ticket_id' => $pendingTicket->id,
            'technician_id' => $dedi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subHours(4),
            'ended_at' => now()->subHour(),
        ]);

        $alreadyRatedTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0031',
            'reported_by' => $siti->id,
            'category_id' => $categoryIt->id,
            'location_id' => $location->id,
            'title' => 'Proyektor Ruang Rapat Utama Redup',
            'description' => 'Lampu proyektor lemah.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::Selesai,
            'submitted_at' => now()->subDays(5),
            'completed_at' => now()->subDays(4),
        ]);

        Feedback::create([
            'ticket_id' => $alreadyRatedTicket->id,
            'submitted_by' => $siti->id,
            'rating_response_time' => 5,
            'rating_quality' => 5,
            'rating_technician' => 5,
            'rating_communication' => 4,
            'overall_rating' => 4.8,
            'comment' => 'Sudah bagus.',
            'submitted_at' => now()->subDays(3),
        ]);

        // View /feedback shows Menunggu Penilaian, Sudah Dinilai, sidebar count = 1, and corrected label Komunikasi Progres
        $this->actingAs($siti)
            ->get('/feedback')
            ->assertOk()
            ->assertSee('Penilaian & Feedback Layanan')
            ->assertSee('Menunggu Penilaian')
            ->assertSee('Sudah Dinilai')
            ->assertSee('Keran Wastafel Pantry Lt. 2 Rusak')
            ->assertSee('Proyektor Ruang Rapat Utama Redup')
            ->assertSee('Kecepatan Penanganan')
            ->assertSee('Kualitas Hasil Perbaikan')
            ->assertSee('Pelayanan Teknisi')
            ->assertSee('Komunikasi Progres')
            ->assertSee('Kirim Feedback Final');

        // Submit 4-aspect feedback (tampering overall_rating=1.0 should be ignored)
        $this->actingAs($siti)
            ->post("/tickets/{$pendingTicket->id}/feedback", [
                'rating_response_time' => 5,
                'rating_quality' => 4,
                'rating_technician' => 5,
                'rating_communication' => 4,
                'overall_rating' => 1.0,
                'comment' => 'Respon cepat dan pengerjaan rapi.',
            ])
            ->assertRedirect(route('feedback.index', ['ticket' => $pendingTicket->id]));

        $feedback = Feedback::query()->where('ticket_id', $pendingTicket->id)->first();
        $this->assertNotNull($feedback);
        $this->assertSame(5, $feedback->rating_response_time);
        $this->assertSame(4, $feedback->rating_quality);
        $this->assertSame(5, $feedback->rating_technician);
        $this->assertSame(4, $feedback->rating_communication);
        $this->assertSame('4.5', (string) $feedback->overall_rating);
        $this->assertSame('Respon cepat dan pengerjaan rapi.', $feedback->comment);

        // UI for that ticket now shows read-only view without submit button
        $this->actingAs($siti)
            ->get("/feedback?ticket={$pendingTicket->id}")
            ->assertOk()
            ->assertSee('Terkirim')
            ->assertSee('4,5 / 5')
            ->assertDontSee('Kirim Feedback Final');
    }

    public function test_duplicate_feedback_and_invalid_ratings_and_unauthorized_access_are_rejected(): void
    {
        [$admin, $dedi, , $siti, $otherPelapor, $categoryPlumbing, , $location] = $this->seedContext();

        $doneTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0040',
            'reported_by' => $siti->id,
            'category_id' => $categoryPlumbing->id,
            'location_id' => $location->id,
            'title' => 'Pipa Pantry Rembes',
            'description' => 'Rembes di bawah wastafel.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::Selesai,
            'submitted_at' => now()->subHours(3),
            'completed_at' => now()->subHour(),
        ]);

        $inProgressTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0041',
            'reported_by' => $siti->id,
            'category_id' => $categoryPlumbing->id,
            'location_id' => $location->id,
            'title' => 'Kran Toilet Bocor',
            'description' => 'Masih dikerjakan.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => Priority::Rendah,
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => now()->subHour(),
        ]);

        // Out-of-range rating fails validation
        $this->actingAs($siti)
            ->from("/feedback?ticket={$doneTicket->id}")
            ->post("/tickets/{$doneTicket->id}/feedback", [
                'rating_response_time' => 6,
                'rating_quality' => 0,
                'rating_technician' => 4,
                'rating_communication' => 4,
            ])
            ->assertRedirect("/feedback?ticket={$doneTicket->id}")
            ->assertSessionHasErrors(['rating_response_time', 'rating_quality']);

        // Other reporter cannot submit feedback on Siti's ticket (FeedbackPolicy)
        $this->actingAs($otherPelapor)
            ->post("/tickets/{$doneTicket->id}/feedback", [
                'rating_response_time' => 5,
                'rating_quality' => 5,
                'rating_technician' => 5,
                'rating_communication' => 5,
            ])
            ->assertForbidden();

        // Other reporter cannot view Siti's ticket on /feedback?ticket=...
        $this->actingAs($otherPelapor)
            ->get("/feedback?ticket={$doneTicket->id}")
            ->assertForbidden();

        // Non-pelapor roles cannot access /feedback or submit feedback
        $this->actingAs($dedi)->get('/feedback')->assertForbidden();
        $this->actingAs($admin)->get('/feedback')->assertForbidden();
        $this->actingAs($dedi)->post("/tickets/{$doneTicket->id}/feedback", [
            'rating_response_time' => 5,
            'rating_quality' => 5,
            'rating_technician' => 5,
            'rating_communication' => 5,
        ])->assertForbidden();

        // Ticket not yet Selesai cannot receive feedback
        $this->actingAs($siti)
            ->post("/tickets/{$inProgressTicket->id}/feedback", [
                'rating_response_time' => 5,
                'rating_quality' => 5,
                'rating_technician' => 5,
                'rating_communication' => 5,
            ])
            ->assertForbidden();

        // First feedback succeeds
        $this->actingAs($siti)
            ->post("/tickets/{$doneTicket->id}/feedback", [
                'rating_response_time' => 4,
                'rating_quality' => 5,
                'rating_technician' => 4,
                'rating_communication' => 5,
            ])
            ->assertRedirect(route('feedback.index', ['ticket' => $doneTicket->id]));

        // Second (duplicate) feedback on same ticket is rejected via FeedbackPolicy
        $this->actingAs($siti)
            ->post("/tickets/{$doneTicket->id}/feedback", [
                'rating_response_time' => 1,
                'rating_quality' => 1,
                'rating_technician' => 1,
                'rating_communication' => 1,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('feedbacks', 1);
    }

    public function test_feedback_analytics_and_dashboard_metrics_services_compute_project_md_formulas(): void
    {
        [$admin, $dedi, $budi, $siti, , $categoryPlumbing, $categoryIt, $location] = $this->seedContext();

        $baseTime = now()->startOfMonth()->addDays(2);

        // 1. Waiting assignment ticket with AI Kritis
        $waitingTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0201',
            'reported_by' => $siti->id,
            'category_id' => $categoryIt->id,
            'location_id' => $location->id,
            'title' => 'Server Rack Panas',
            'description' => 'Pendingin mati.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'ai_priority' => Priority::Kritis,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $baseTime,
        ]);

        TicketClaim::create([
            'ticket_id' => $waitingTicket->id,
            'technician_id' => $budi->id,
            'status' => ClaimStatus::Pending,
            'created_at' => $baseTime->copy()->addMinutes(5),
        ]);

        // 2. Active in-progress ticket assigned to Budi (priority matches AI: Tinggi === Tinggi)
        $inProgressTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0202',
            'reported_by' => $siti->id,
            'category_id' => $categoryIt->id,
            'location_id' => $location->id,
            'title' => 'Switch Lantai 2 Bermasalah',
            'description' => 'Port putus.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'ai_priority' => Priority::Tinggi,
            'final_priority' => Priority::Tinggi,
            'priority_set_at' => $baseTime->copy()->addMinutes(30),
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => $baseTime,
        ]);

        TicketAssignment::create([
            'ticket_id' => $inProgressTicket->id,
            'technician_id' => $budi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => $baseTime->copy()->addMinutes(35),
        ]);

        // 3. Completed ticket assigned to Budi (priority overridden: AI=Rendah, Final=Sedang) + feedback
        $doneBudi = Ticket::create([
            'ticket_number' => 'TKT-2026-0203',
            'reported_by' => $siti->id,
            'category_id' => $categoryPlumbing->id,
            'location_id' => $location->id,
            'title' => 'Wastafel Tersumbat',
            'description' => 'Saluran mampet.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'ai_priority' => Priority::Rendah,
            'final_priority' => Priority::Sedang,
            'priority_set_at' => $baseTime->copy()->addMinutes(10),
            'status' => TicketStatus::Selesai,
            'submitted_at' => $baseTime,
            'completed_at' => $baseTime->copy()->addHours(4),
        ]);

        TicketAssignment::create([
            'ticket_id' => $doneBudi->id,
            'technician_id' => $budi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => $baseTime->copy()->addHour(), // duration = 3.0 hours
            'ended_at' => $baseTime->copy()->addHours(4),
        ]);

        Feedback::create([
            'ticket_id' => $doneBudi->id,
            'submitted_by' => $siti->id,
            'rating_response_time' => 5,
            'rating_quality' => 4,
            'rating_technician' => 5,
            'rating_communication' => 4,
            'overall_rating' => 4.5,
            'comment' => 'Bagus sekali',
            'submitted_at' => $baseTime->copy()->addHours(5),
        ]);

        $analyticsService = app(FeedbackAnalyticsService::class);
        $metricsService = app(DashboardMetricsService::class);

        $satisfaction = $analyticsService->getSatisfactionAnalytics('30_days');
        $this->assertSame(1, $satisfaction['total_feedbacks']);
        $this->assertSame(1, $satisfaction['completed_tickets_count']);
        $this->assertSame(100.0, $satisfaction['participation_rate']);
        $this->assertSame(4.5, $satisfaction['overall_average']);
        $this->assertSame(5.0, $satisfaction['aspect_averages']['rating_response_time']['average']);
        $this->assertSame(4.0, $satisfaction['aspect_averages']['rating_communication']['average']);
        $this->assertCount(1, $satisfaction['comments']);

        $adminMetrics = $metricsService->getAdminMetrics('30_days');
        $this->assertSame(1, $adminMetrics['cards']['waiting_assignment']);
        $this->assertSame(1, $adminMetrics['cards']['waiting_assignment_critical_ai']);
        $this->assertSame(1, $adminMetrics['cards']['in_progress']);
        $this->assertSame(1, $adminMetrics['cards']['in_progress_active_technicians']);
        $this->assertSame(0, $adminMetrics['cards']['waiting_verification']);
        $this->assertSame(4.5, $adminMetrics['cards']['satisfaction_average']);
        $this->assertSame(50.0, $adminMetrics['ai_accuracy_percentage']); // 1 match out of 2 with both
        $this->assertSame(20.0, $adminMetrics['avg_initial_response_minutes']); // avg(30, 10) = 20
        $this->assertSame(4.0, $adminMetrics['avg_total_completion_hours']); // 4 hours

        $dediWorkload = $adminMetrics['technicians_workload']->firstWhere('id', $dedi->id);
        $budiWorkload = $adminMetrics['technicians_workload']->firstWhere('id', $budi->id);
        $this->assertSame('Tersedia', $dediWorkload['label']);
        $this->assertSame('1 tugas aktif', $budiWorkload['label']);

        $budiMetrics = $metricsService->getTechnicianMetrics($budi, 'this_month');
        $this->assertSame(1, $budiMetrics['cards']['completed_count']);
        $this->assertSame(1, $budiMetrics['cards']['active_tasks_count']);
        $this->assertSame(0, $budiMetrics['cards']['waiting_verification_count']);
        $this->assertSame(3.0, $budiMetrics['cards']['avg_completion_hours']);
        $this->assertTrue($budiMetrics['cards']['is_faster_than_target']);
        $this->assertSame(4.5, $budiMetrics['cards']['rating_average']);
        $this->assertCount(1, $budiMetrics['pending_claims']);
    }
}
