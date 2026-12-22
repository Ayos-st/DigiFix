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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAnalyticsAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function seedContext(): array
    {
        $division = Division::create([
            'division_code' => 'DIV-OPR',
            'name' => 'Divisi Operasional',
            'is_active' => true,
        ]);

        $catIt = TicketCategory::create([
            'name' => 'IT & Perangkat',
            'is_active' => true,
        ]);

        $catAc = TicketCategory::create([
            'name' => 'AC & Tata Udara',
            'is_active' => true,
        ]);

        $location = Location::create([
            'name' => 'Ruang Rapat A',
            'building' => 'Gedung Utama',
            'floor' => 'Lt. 1',
            'is_active' => true,
        ]);

        $admin = User::factory()->admin()->create([
            'name' => 'Rizky Pratama',
            'division_id' => $division->id,
        ]);
        $budi = User::factory()->teknisi()->create([
            'name' => 'Budi Santoso',
            'division_id' => $division->id,
            'specialization' => 'AC & Listrik',
        ]);
        $dedi = User::factory()->teknisi()->create([
            'name' => 'Dedi Wijaya',
            'division_id' => $division->id,
            'specialization' => 'Umum & Sanitasi',
        ]);
        $siti = User::factory()->pelapor()->create([
            'name' => 'Siti Aminah',
            'division_id' => $division->id,
        ]);

        return [$admin, $budi, $dedi, $siti, $catIt, $catAc, $location];
    }

    public function test_admin_analytics_displays_4_aspects_overall_average_without_overall_bar_and_filters_comments(): void
    {
        [$admin, $budi, , $siti, $catIt, $catAc, $location] = $this->seedContext();

        $ticket1 = Ticket::create([
            'ticket_number' => 'TKT-2026-0301',
            'reported_by' => $siti->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Proyektor Ruang Rapat Redup',
            'description' => 'Lampu redup.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::Selesai,
            'submitted_at' => now()->subDays(3),
            'completed_at' => now()->subDays(2),
        ]);

        $ticket2 = Ticket::create([
            'ticket_number' => 'TKT-2026-0302',
            'reported_by' => $siti->id,
            'category_id' => $catAc->id,
            'location_id' => $location->id,
            'title' => 'AC Ruang Rapat Berisik',
            'description' => 'Suara keras.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => Priority::Rendah,
            'status' => TicketStatus::Selesai,
            'submitted_at' => now()->subDays(2),
            'completed_at' => now()->subDay(),
        ]);

        Feedback::create([
            'ticket_id' => $ticket1->id,
            'submitted_by' => $siti->id,
            'rating_response_time' => 5,
            'rating_quality' => 5,
            'rating_technician' => 5,
            'rating_communication' => 4,
            'overall_rating' => 4.8,
            'comment' => 'Proyektor kembali terang.',
            'submitted_at' => now()->subDays(2),
        ]);

        Feedback::create([
            'ticket_id' => $ticket2->id,
            'submitted_by' => $siti->id,
            'rating_response_time' => 4,
            'rating_quality' => 4,
            'rating_technician' => 5,
            'rating_communication' => 4,
            'overall_rating' => 4.3,
            'comment' => 'AC sudah tenang lagi.',
            'submitted_at' => now()->subDay(),
        ]);

        // Non-admin is forbidden
        $this->actingAs($budi)->get('/admin/analytics')->assertForbidden();
        $this->actingAs($siti)->get('/admin/analytics')->assertForbidden();

        // Admin views analytics: 4 aspek (never 5 aspek), no Kepuasan Keseluruhan bar, comments visible
        $this->actingAs($admin)
            ->get('/admin/analytics')
            ->assertOk()
            ->assertSee('Analitik Kepuasan Layanan')
            ->assertSee('pada 4 aspek layanan')
            ->assertDontSee('5 aspek')
            ->assertDontSee('Kepuasan Keseluruhan')
            ->assertSee('Rata-rata Kepuasan Umum')
            ->assertSee('4,6')
            ->assertSee('2')
            ->assertSee('100% tingkat partisipasi pelapor')
            ->assertSee('Pelayanan Teknisi')
            ->assertSee('Kualitas Hasil Perbaikan')
            ->assertSee('Komunikasi Progres')
            ->assertSee('Kecepatan Penanganan')
            ->assertSee('Proyektor kembali terang.')
            ->assertSee('AC sudah tenang lagi.');

        // Search comment filter
        $this->actingAs($admin)
            ->get('/admin/analytics?search=Proyektor')
            ->assertOk()
            ->assertSee('Proyektor kembali terang.')
            ->assertDontSee('AC sudah tenang lagi.');
    }

    public function test_admin_dashboard_renders_metrics_and_workload_formulas(): void
    {
        [$admin, $budi, $dedi, $siti, $catIt, $catAc, $location] = $this->seedContext();

        $base = now()->subDays(2);

        // Waiting ticket with AI Kritis
        Ticket::create([
            'ticket_number' => 'TKT-2026-0401',
            'reported_by' => $siti->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Switch Utama Mati',
            'description' => 'Jaringan terputus.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'ai_priority' => Priority::Kritis,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $base,
        ]);

        // In-progress ticket assigned to Budi
        $inProgress = Ticket::create([
            'ticket_number' => 'TKT-2026-0402',
            'reported_by' => $siti->id,
            'category_id' => $catAc->id,
            'location_id' => $location->id,
            'title' => 'AC Ruang Server Bocor',
            'description' => 'Air menetes.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'ai_priority' => Priority::Kritis,
            'final_priority' => Priority::Kritis,
            'priority_set_at' => $base->copy()->addMinutes(20),
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => $base,
        ]);

        TicketAssignment::create([
            'ticket_id' => $inProgress->id,
            'technician_id' => $budi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => $base->copy()->addMinutes(25),
        ]);

        // Waiting verification ticket assigned to Budi
        $waitingVerification = Ticket::create([
            'ticket_number' => 'TKT-2026-0403',
            'reported_by' => $siti->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Printer HRD Macet',
            'description' => 'Paper jam.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'ai_priority' => Priority::Sedang,
            'final_priority' => Priority::Sedang,
            'priority_set_at' => $base->copy()->addMinutes(10),
            'status' => TicketStatus::MenungguVerifikasi,
            'submitted_at' => $base,
        ]);

        TicketAssignment::create([
            'ticket_id' => $waitingVerification->id,
            'technician_id' => $budi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => $base->copy()->addMinutes(15),
        ]);

        // Completed ticket with feedback
        $done = Ticket::create([
            'ticket_number' => 'TKT-2026-0404',
            'reported_by' => $siti->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Kabel HDMI Rusak',
            'description' => 'Tidak ada sinyal.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'ai_priority' => Priority::Rendah,
            'final_priority' => Priority::Rendah,
            'priority_set_at' => $base->copy()->addMinutes(30),
            'status' => TicketStatus::Selesai,
            'submitted_at' => $base,
            'completed_at' => $base->copy()->addHours(4),
        ]);

        TicketAssignment::create([
            'ticket_id' => $done->id,
            'technician_id' => $dedi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => $base->copy()->addMinutes(35),
            'ended_at' => $base->copy()->addHours(4),
        ]);

        Feedback::create([
            'ticket_id' => $done->id,
            'submitted_by' => $siti->id,
            'rating_response_time' => 5,
            'rating_quality' => 4,
            'rating_technician' => 5,
            'rating_communication' => 5,
            'overall_rating' => 4.8,
            'comment' => 'Bagus.',
            'submitted_at' => $base->copy()->addHours(5),
        ]);

        $this->actingAs($budi)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($siti)->get('/admin/dashboard')->assertForbidden();

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Statistik & Analisis')
            ->assertDontSee('placeholder')
            ->assertSee('Perlu Tinjauan Admin')
            ->assertSee('1 rekomendasi Kritis siap ditugaskan')
            ->assertSee('Dalam Pengerjaan')
            ->assertSee('Ditangani oleh 1 teknisi aktif')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Kepuasan Layanan')
            ->assertSee('4,8')
            ->assertSee('Dari 1 feedback tiket selesai')
            ->assertSee('Distribusi 2 Kategori Kerusakan')
            ->assertSee('Beban Kerja Teknisi')
            ->assertSee('2 tugas aktif')
            ->assertSee('Tersedia')
            ->assertSee('Akurasi persetujuan rekomendasi AI oleh Admin: 100%')
            ->assertSee('20 menit')
            ->assertSee('4,0 jam');
    }
}
