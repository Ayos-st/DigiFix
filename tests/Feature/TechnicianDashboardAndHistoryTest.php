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
use App\Models\TicketWorkLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TechnicianDashboardAndHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function seedContext(): array
    {
        $division = Division::create([
            'division_code' => 'DIV-OPR',
            'name' => 'Operasional & Sarana',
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
            'name' => 'Meja Resepsionis',
            'building' => 'Gedung Utama',
            'floor' => 'Lt. 1',
            'is_active' => true,
        ]);

        $admin = User::factory()->admin()->create(['division_id' => $division->id]);
        $budi = User::factory()->teknisi()->create([
            'name' => 'Budi Santoso',
            'division_id' => $division->id,
            'specialization' => 'Sarana & IT',
        ]);
        $dedi = User::factory()->teknisi()->create([
            'name' => 'Dedi Wijaya',
            'division_id' => $division->id,
            'specialization' => 'Umum & Sanitasi',
        ]);
        $pelapor = User::factory()->pelapor()->create(['division_id' => $division->id]);

        return [$admin, $budi, $dedi, $pelapor, $catIt, $catAc, $location];
    }

    public function test_technician_dashboard_shows_only_own_metrics_without_ai_recommendations(): void
    {
        [$admin, $budi, $dedi, $pelapor, $catIt, $catAc, $location] = $this->seedContext();

        $base = now()->startOfMonth()->addDay();

        // Budi's completed ticket this month (3.0 hours) with rating 4.8
        $budiDone = Ticket::create([
            'ticket_number' => 'TKT-2026-0501',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Kabel LAN Resepsionis Putus',
            'description' => 'Putus konektor.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::Selesai,
            'submitted_at' => $base,
            'completed_at' => $base->copy()->addHours(4),
        ]);
        TicketAssignment::create([
            'ticket_id' => $budiDone->id,
            'technician_id' => $budi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => $base->copy()->addHour(),
            'ended_at' => $base->copy()->addHours(4),
        ]);
        Feedback::create([
            'ticket_id' => $budiDone->id,
            'submitted_by' => $pelapor->id,
            'rating_response_time' => 5,
            'rating_quality' => 5,
            'rating_technician' => 5,
            'rating_communication' => 4,
            'overall_rating' => 4.8,
            'submitted_at' => $base->copy()->addHours(5),
        ]);

        // Budi's active task (Menunggu Verifikasi)
        $budiActive = Ticket::create([
            'ticket_number' => 'TKT-2026-0502',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Switch Ruang HRD Mati',
            'description' => 'Adaptor rusak.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => Priority::Tinggi,
            'status' => TicketStatus::MenungguVerifikasi,
            'submitted_at' => $base,
        ]);
        TicketAssignment::create([
            'ticket_id' => $budiActive->id,
            'technician_id' => $budi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => $base->copy()->addHour(),
        ]);

        // Budi's pending claim (with AI priority Kritis that must NOT be displayed)
        $openForClaim = Ticket::create([
            'ticket_number' => 'TKT-2026-0503',
            'reported_by' => $pelapor->id,
            'category_id' => $catAc->id,
            'location_id' => $location->id,
            'title' => 'AC Ruang Server Bocor',
            'description' => 'Air menetes.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'ai_priority' => Priority::Kritis,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $base,
        ]);
        TicketClaim::create([
            'ticket_id' => $openForClaim->id,
            'technician_id' => $budi->id,
            'status' => ClaimStatus::Pending,
            'created_at' => $base,
        ]);

        // Dedi's completed ticket (should NOT appear in Budi's metrics)
        $dediDone = Ticket::create([
            'ticket_number' => 'TKT-2026-0504',
            'reported_by' => $pelapor->id,
            'category_id' => $catAc->id,
            'location_id' => $location->id,
            'title' => 'AC Ruang Keuangan Dingin Berlebih',
            'description' => 'Thermostat error.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => Priority::Rendah,
            'status' => TicketStatus::Selesai,
            'submitted_at' => $base,
            'completed_at' => $base->copy()->addHours(2),
        ]);
        TicketAssignment::create([
            'ticket_id' => $dediDone->id,
            'technician_id' => $dedi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => $base->copy()->addHour(),
            'ended_at' => $base->copy()->addHours(2),
        ]);

        $this->actingAs($admin)->get('/technician/dashboard')->assertForbidden();
        $this->actingAs($pelapor)->get('/technician/dashboard')->assertForbidden();

        $this->actingAs($budi)
            ->get('/technician/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Kinerja Teknisi')
            ->assertDontSee('placeholder')
            ->assertSee('Tugas Selesai')
            ->assertSee('+1 dibanding bulan lalu')
            ->assertSee('Tugas Aktif')
            ->assertSee('1 menunggu verifikasi Admin')
            ->assertSee('Rata-rata Selesai')
            ->assertSee('3,0')
            ->assertSee('Lebih cepat dari target 4,5 jam')
            ->assertSee('Rating Pelapor')
            ->assertSee('4,8')
            ->assertSee('Dari 1 penilaian pelayanan')
            ->assertSee('Pekerjaan Selesai per Kategori')
            ->assertSee('IT & Perangkat')
            ->assertSee('1 tiket (100%)')
            ->assertSee('Status Pengajuan Ambil Tiket')
            ->assertSee('AC Ruang Server Bocor')
            ->assertSee('Menunggu Admin')
            ->assertDontSee('Kritis')
            ->assertDontSee('AC Ruang Keuangan Dingin Berlebih');
    }

    public function test_technician_history_lists_only_own_completed_tickets_with_work_summary_and_rating(): void
    {
        [$admin, $budi, $dedi, $pelapor, $catIt, $catAc, $location] = $this->seedContext();

        // Budi's completed & rated ticket
        $budiRated = Ticket::create([
            'ticket_number' => 'TKT-2026-0601',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Kabel LAN Meja Resepsionis Putus',
            'description' => 'Tidak ada koneksi.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::Selesai,
            'submitted_at' => now()->subDays(2),
            'completed_at' => now()->subDay(),
        ]);
        TicketAssignment::create([
            'ticket_id' => $budiRated->id,
            'technician_id' => $budi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subDays(2),
            'ended_at' => now()->subDay(),
        ]);
        TicketWorkLog::create([
            'ticket_id' => $budiRated->id,
            'technician_id' => $budi->id,
            'work_description' => 'Crimping ulang konektor RJ45.',
            'result' => 'Uji ping ke router utama stabil.',
            'created_at' => now()->subDay(),
        ]);
        Feedback::create([
            'ticket_id' => $budiRated->id,
            'submitted_by' => $pelapor->id,
            'rating_response_time' => 5,
            'rating_quality' => 5,
            'rating_technician' => 5,
            'rating_communication' => 4,
            'overall_rating' => 4.8,
            'submitted_at' => now(),
        ]);

        // Budi's completed & unrated ticket
        $budiUnrated = Ticket::create([
            'ticket_number' => 'TKT-2026-0602',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Proyektor Ruang Rapat Utama Redup',
            'description' => 'Redup.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::Selesai,
            'submitted_at' => now()->subDays(3),
            'completed_at' => now()->subDays(2),
        ]);
        TicketAssignment::create([
            'ticket_id' => $budiUnrated->id,
            'technician_id' => $budi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subDays(3),
            'ended_at' => now()->subDays(2),
        ]);
        TicketWorkLog::create([
            'ticket_id' => $budiUnrated->id,
            'technician_id' => $budi->id,
            'work_description' => 'Mengganti modul lampu proyektor baru.',
            'result' => 'Kalibrasi fokus layar selesai.',
            'created_at' => now()->subDays(2),
        ]);

        // Dedi's completed ticket (must NOT show for Budi)
        $dediDone = Ticket::create([
            'ticket_number' => 'TKT-2026-0603',
            'reported_by' => $pelapor->id,
            'category_id' => $catAc->id,
            'location_id' => $location->id,
            'title' => 'Pembersihan Filter AC Lobi',
            'description' => 'Berdebu.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => Priority::Rendah,
            'status' => TicketStatus::Selesai,
            'submitted_at' => now()->subDays(2),
            'completed_at' => now()->subDay(),
        ]);
        TicketAssignment::create([
            'ticket_id' => $dediDone->id,
            'technician_id' => $dedi->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subDays(2),
            'ended_at' => now()->subDay(),
        ]);

        $this->actingAs($admin)->get('/technician/history')->assertForbidden();
        $this->actingAs($pelapor)->get('/technician/history')->assertForbidden();

        $this->actingAs($budi)
            ->get('/technician/history')
            ->assertOk()
            ->assertSee('Riwayat Pekerjaan Selesai')
            ->assertSee('2 Tugas Selesai Bulan Ini')
            ->assertSee('Kabel LAN Meja Resepsionis Putus')
            ->assertSee('Crimping ulang konektor RJ45.')
            ->assertSee('Uji ping ke router utama stabil.')
            ->assertSee('4,8 / 5')
            ->assertSee('Proyektor Ruang Rapat Utama Redup')
            ->assertSee('Belum dinilai')
            ->assertDontSee('Pembersihan Filter AC Lobi');
    }
}
