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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketOrderingTabsAndDashboardLinksTest extends TestCase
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
            'name' => 'Ruang Server Lt. 2',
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

        $pelapor = User::factory()->pelapor()->create([
            'name' => 'Fikri Pelapor',
            'division_id' => $division->id,
        ]);

        return [$admin, $farhan, $tinto, $pelapor, $catIt, $catAc, $location];
    }

    public function test_admin_tickets_are_ordered_by_active_status_then_priority_then_recency_across_pagination(): void
    {
        [$admin, , , $pelapor, $catIt, , $location] = $this->seedContext();
        $now = now();

        // Insert Selesai & Ditolak with Kritis priority and newest timestamps FIRST in DB
        // to prove SQL ORDER BY CASE pushes them below all active tickets across pagination.
        $selesaiKritis = Ticket::create([
            'ticket_number' => 'TKT-2026-1001',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Tiket Selesai Kritis Terbaru',
            'description' => 'Sudah selesai.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => Priority::Kritis,
            'status' => TicketStatus::Selesai,
            'submitted_at' => $now->copy(),
            'completed_at' => $now->copy(),
        ]);

        $ditolakTinggi = Ticket::create([
            'ticket_number' => 'TKT-2026-1002',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Tiket Ditolak Tinggi Terbaru',
            'description' => 'Ditolak.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => Priority::Tinggi,
            'status' => TicketStatus::Ditolak,
            'submitted_at' => $now->copy()->subMinute(),
        ]);

        $selesaiNull = Ticket::create([
            'ticket_number' => 'TKT-2026-1003',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Tiket Selesai Tanpa Prioritas',
            'description' => 'Selesai.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => null,
            'status' => TicketStatus::Selesai,
            'submitted_at' => $now->copy()->subMinutes(2),
            'completed_at' => $now->copy(),
        ]);

        // Create 15 active tickets in mixed order covering all priorities + null + recency tie-breakers
        $activeNullOld = Ticket::create([
            'ticket_number' => 'TKT-2026-1004',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Aktif Null Lama',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now->copy()->subHours(10),
        ]);

        $activeRendah = Ticket::create([
            'ticket_number' => 'TKT-2026-1005',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Aktif Rendah',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => Priority::Rendah,
            'status' => TicketStatus::MenungguVerifikasi,
            'submitted_at' => $now->copy()->subHours(9),
        ]);

        $activeSedang = Ticket::create([
            'ticket_number' => 'TKT-2026-1006',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Aktif Sedang',
            'description' => 'Desc.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => $now->copy()->subHours(8),
        ]);

        $activeTinggi = Ticket::create([
            'ticket_number' => 'TKT-2026-1007',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Aktif Tinggi',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => Priority::Tinggi,
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => $now->copy()->subHours(7),
        ]);

        $activeKritisOld = Ticket::create([
            'ticket_number' => 'TKT-2026-1008',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Aktif Kritis Lama',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => Priority::Kritis,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now->copy()->subHours(6),
        ]);

        $activeKritisNew = Ticket::create([
            'ticket_number' => 'TKT-2026-1009',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Aktif Kritis Baru',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => Priority::Kritis,
            'status' => TicketStatus::MenungguVerifikasi,
            'submitted_at' => $now->copy()->subHours(1),
        ]);

        // Fill remaining 9 active Sedang slots so total = 18 tickets (15 on page 1, 3 on page 2)
        $fillerNumbers = [];
        for ($i = 1; $i <= 9; $i++) {
            $filler = Ticket::create([
                'ticket_number' => sprintf('TKT-2026-11%02d', $i),
                'reported_by' => $pelapor->id,
                'category_id' => $catIt->id,
                'location_id' => $location->id,
                'title' => "Aktif Sedang Filler {$i}",
                'description' => 'Desc.',
                'impact' => 'Sedang',
                'safety_risk' => false,
                'final_priority' => Priority::Sedang,
                'status' => TicketStatus::MenungguPenugasan,
                'submitted_at' => $now->copy()->subHours(20 + $i),
            ]);
            $fillerNumbers[] = $filler->ticket_number;
        }

        $expectedPage1 = array_merge([
            $activeKritisNew->ticket_number,
            $activeKritisOld->ticket_number,
            $activeTinggi->ticket_number,
            $activeSedang->ticket_number,
        ], $fillerNumbers, [
            $activeRendah->ticket_number,
            $activeNullOld->ticket_number,
        ]);

        $this->actingAs($admin)
            ->get('/admin/tickets')
            ->assertOk()
            ->assertViewHas('tickets', fn ($paginator) => $paginator->pluck('ticket_number')->all() === $expectedPage1)
            ->assertSeeInOrder([
                $activeKritisNew->ticket_number,
                $activeKritisOld->ticket_number,
                $activeTinggi->ticket_number,
                $activeSedang->ticket_number,
                $activeRendah->ticket_number,
                $activeNullOld->ticket_number,
            ])
            ->assertDontSee($selesaiKritis->ticket_number)
            ->assertDontSee($ditolakTinggi->ticket_number)
            ->assertDontSee($selesaiNull->ticket_number);

        $expectedPage2 = [
            $selesaiKritis->ticket_number,
            $ditolakTinggi->ticket_number,
            $selesaiNull->ticket_number,
        ];

        $this->actingAs($admin)
            ->get('/admin/tickets?page=2')
            ->assertOk()
            ->assertViewHas('tickets', fn ($paginator) => $paginator->pluck('ticket_number')->all() === $expectedPage2)
            ->assertSeeInOrder($expectedPage2);
    }

    public function test_technician_ticket_lists_order_by_priority_then_recency_and_show_updated_empty_copy(): void
    {
        [$admin, $farhan, $tinto, $pelapor, $catIt, $catAc, $location] = $this->seedContext();
        $now = now();

        // Tinto has 0 active tasks -> sees updated empty state copy
        $this->actingAs($tinto)
            ->get('/technician/tickets?tab=tugas-saya')
            ->assertOk()
            ->assertSee('mengambil tiket baru')
            ->assertDontSee('mengajukan pengambilan tiket baru');

        // Farhan's active tasks (inserted out of priority order)
        $taskNull = Ticket::create([
            'ticket_number' => 'TKT-2026-2001',
            'reported_by' => $pelapor->id,
            'category_id' => $catAc->id,
            'location_id' => $location->id,
            'title' => 'Tugas Null',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => null,
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => $now->copy(),
        ]);
        $taskRendah = Ticket::create([
            'ticket_number' => 'TKT-2026-2002',
            'reported_by' => $pelapor->id,
            'category_id' => $catAc->id,
            'location_id' => $location->id,
            'title' => 'Tugas Rendah',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => Priority::Rendah,
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => $now->copy()->subMinutes(5),
        ]);
        $taskSedang = Ticket::create([
            'ticket_number' => 'TKT-2026-2003',
            'reported_by' => $pelapor->id,
            'category_id' => $catAc->id,
            'location_id' => $location->id,
            'title' => 'Tugas Sedang',
            'description' => 'Desc.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::MenungguVerifikasi,
            'submitted_at' => $now->copy()->subMinutes(10),
        ]);
        $taskTinggi = Ticket::create([
            'ticket_number' => 'TKT-2026-2004',
            'reported_by' => $pelapor->id,
            'category_id' => $catAc->id,
            'location_id' => $location->id,
            'title' => 'Tugas Tinggi',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => Priority::Tinggi,
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => $now->copy()->subMinutes(15),
        ]);
        $taskKritisOld = Ticket::create([
            'ticket_number' => 'TKT-2026-2005',
            'reported_by' => $pelapor->id,
            'category_id' => $catAc->id,
            'location_id' => $location->id,
            'title' => 'Tugas Kritis Lama',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => Priority::Kritis,
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => $now->copy()->subHours(2),
        ]);
        $taskKritisNew = Ticket::create([
            'ticket_number' => 'TKT-2026-2006',
            'reported_by' => $pelapor->id,
            'category_id' => $catAc->id,
            'location_id' => $location->id,
            'title' => 'Tugas Kritis Baru',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => Priority::Kritis,
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => $now->copy()->subHour(),
        ]);

        foreach ([$taskNull, $taskRendah, $taskSedang, $taskTinggi, $taskKritisOld, $taskKritisNew] as $task) {
            TicketAssignment::create([
                'ticket_id' => $task->id,
                'technician_id' => $farhan->id,
                'assigned_by' => $admin->id,
                'assigned_at' => $now,
            ]);
        }

        // Open tickets (inserted out of priority order)
        $openNull = Ticket::create([
            'ticket_number' => 'TKT-2026-2101',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Terbuka Null',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now->copy(),
        ]);
        $openRendah = Ticket::create([
            'ticket_number' => 'TKT-2026-2102',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Terbuka Rendah',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => Priority::Rendah,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now->copy()->subMinutes(5),
        ]);
        $openSedang = Ticket::create([
            'ticket_number' => 'TKT-2026-2103',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Terbuka Sedang',
            'description' => 'Desc.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now->copy()->subMinutes(10),
        ]);
        $openTinggi = Ticket::create([
            'ticket_number' => 'TKT-2026-2104',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Terbuka Tinggi',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => Priority::Tinggi,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now->copy()->subMinutes(15),
        ]);
        $openKritisOld = Ticket::create([
            'ticket_number' => 'TKT-2026-2105',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Terbuka Kritis Lama',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => Priority::Kritis,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now->copy()->subHours(2),
        ]);
        $openKritisNew = Ticket::create([
            'ticket_number' => 'TKT-2026-2106',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Terbuka Kritis Baru',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => Priority::Kritis,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now->copy()->subHour(),
        ]);

        $expectedMyTasks = [
            $taskKritisNew->ticket_number,
            $taskKritisOld->ticket_number,
            $taskTinggi->ticket_number,
            $taskSedang->ticket_number,
            $taskRendah->ticket_number,
            $taskNull->ticket_number,
        ];

        $this->actingAs($farhan)
            ->get('/technician/tickets?tab=tugas-saya')
            ->assertOk()
            ->assertViewHas('myTasks', fn ($tasks) => $tasks->pluck('ticket_number')->all() === $expectedMyTasks)
            ->assertSeeInOrder($expectedMyTasks);

        $expectedOpenTickets = [
            $openKritisNew->ticket_number,
            $openKritisOld->ticket_number,
            $openTinggi->ticket_number,
            $openSedang->ticket_number,
            $openRendah->ticket_number,
            $openNull->ticket_number,
        ];

        $this->actingAs($farhan)
            ->get('/technician/tickets?tab=terbuka')
            ->assertOk()
            ->assertViewHas('openTickets', fn ($tickets) => $tickets->pluck('ticket_number')->all() === $expectedOpenTickets)
            ->assertSeeInOrder($expectedOpenTickets);
    }

    public function test_reporter_tickets_are_ordered_by_active_status_then_priority_then_recency_across_pagination(): void
    {
        [, , , $pelapor, $catIt, , $location] = $this->seedContext();
        $now = now();

        $selesaiKritis = Ticket::create([
            'ticket_number' => 'TKT-2026-3001',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Pelapor Selesai Kritis',
            'description' => 'Selesai.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => Priority::Kritis,
            'status' => TicketStatus::Selesai,
            'submitted_at' => $now->copy(),
            'completed_at' => $now->copy(),
        ]);

        $ditolakSedang = Ticket::create([
            'ticket_number' => 'TKT-2026-3002',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Pelapor Ditolak Sedang',
            'description' => 'Ditolak.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::Ditolak,
            'submitted_at' => $now->copy()->subMinute(),
        ]);

        $activeNull = Ticket::create([
            'ticket_number' => 'TKT-2026-3003',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Pelapor Aktif Null',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now->copy()->subHours(5),
        ]);

        $activeRendah = Ticket::create([
            'ticket_number' => 'TKT-2026-3004',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Pelapor Aktif Rendah',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => Priority::Rendah,
            'status' => TicketStatus::MenungguVerifikasi,
            'submitted_at' => $now->copy()->subHours(4),
        ]);

        $activeTinggi = Ticket::create([
            'ticket_number' => 'TKT-2026-3005',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Pelapor Aktif Tinggi',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => Priority::Tinggi,
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => $now->copy()->subHours(3),
        ]);

        $activeKritis = Ticket::create([
            'ticket_number' => 'TKT-2026-3006',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Pelapor Aktif Kritis',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => Priority::Kritis,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now->copy()->subHours(6),
        ]);

        $fillerNumbers = [];
        for ($i = 1; $i <= 11; $i++) {
            $filler = Ticket::create([
                'ticket_number' => sprintf('TKT-2026-31%02d', $i),
                'reported_by' => $pelapor->id,
                'category_id' => $catIt->id,
                'location_id' => $location->id,
                'title' => "Pelapor Aktif Sedang {$i}",
                'description' => 'Desc.',
                'impact' => 'Sedang',
                'safety_risk' => false,
                'final_priority' => Priority::Sedang,
                'status' => TicketStatus::DalamPengerjaan,
                'submitted_at' => $now->copy()->subHours(10 + $i),
            ]);
            $fillerNumbers[] = $filler->ticket_number;
        }

        $expectedPage1 = array_merge([
            $activeKritis->ticket_number,
            $activeTinggi->ticket_number,
        ], $fillerNumbers, [
            $activeRendah->ticket_number,
            $activeNull->ticket_number,
        ]);

        $this->actingAs($pelapor)
            ->get('/tickets')
            ->assertOk()
            ->assertViewHas('tickets', fn ($paginator) => $paginator->pluck('ticket_number')->all() === $expectedPage1)
            ->assertDontSee($selesaiKritis->ticket_number)
            ->assertDontSee($ditolakSedang->ticket_number);

        $expectedPage2 = [
            $selesaiKritis->ticket_number,
            $ditolakSedang->ticket_number,
        ];

        $this->actingAs($pelapor)
            ->get('/tickets?page=2')
            ->assertOk()
            ->assertViewHas('tickets', fn ($paginator) => $paginator->pluck('ticket_number')->all() === $expectedPage2)
            ->assertSeeInOrder($expectedPage2);
    }

    public function test_admin_status_tabs_combine_with_filters_pagination_and_reset_page_on_switch(): void
    {
        [$admin, , , $pelapor, $catIt, $catAc, $location] = $this->seedContext();
        $now = now();

        // Create 16 matching tickets for combined filter: status=dalam_pengerjaan, search=Server, category_id=$catIt->id, priority=tinggi
        $matchingNumbers = [];
        for ($i = 1; $i <= 16; $i++) {
            $ticket = Ticket::create([
                'ticket_number' => sprintf('TKT-2026-40%02d', $i),
                'reported_by' => $pelapor->id,
                'category_id' => $catIt->id,
                'location_id' => $location->id,
                'title' => "Gangguan Server Rack {$i}",
                'description' => 'Server down.',
                'impact' => 'Tinggi',
                'safety_risk' => false,
                'final_priority' => Priority::Tinggi,
                'status' => TicketStatus::DalamPengerjaan,
                'submitted_at' => $now->copy()->subMinutes($i),
            ]);
            $matchingNumbers[] = $ticket->ticket_number;
        }

        // Distractors that fail one of the combined filters
        $otherStatus = Ticket::create([
            'ticket_number' => 'TKT-2026-4901',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Gangguan Server Menunggu',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => Priority::Tinggi,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now,
        ]);

        $otherCategory = Ticket::create([
            'ticket_number' => 'TKT-2026-4902',
            'reported_by' => $pelapor->id,
            'category_id' => $catAc->id,
            'location_id' => $location->id,
            'title' => 'AC Server Bocor',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => false,
            'final_priority' => Priority::Tinggi,
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => $now,
        ]);

        $otherPriority = Ticket::create([
            'ticket_number' => 'TKT-2026-4903',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Server Lampu Redup',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => Priority::Rendah,
            'status' => TicketStatus::DalamPengerjaan,
            'submitted_at' => $now,
        ]);

        $indexResponse = $this->actingAs($admin)
            ->get('/admin/tickets')
            ->assertOk()
            ->assertSee('overflow-x-auto whitespace-nowrap', false)
            ->assertDontSee('name="status"', false)
            ->assertSee('Semua')
            ->assertSee('Menunggu Penugasan')
            ->assertSee('Dalam Pengerjaan')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Selesai')
            ->assertSee('Ditolak');

        $indexResponse->assertViewHas('statusTabs', fn (array $tabs) => count($tabs) === 6);

        // Combined filter + page=2: shows the 16th item, hides distractors, preserves filters in hidden input & pagination,
        // and tab links preserve filters while omitting page= (resetting page to 1).
        $filteredPage2 = $this->actingAs($admin)
            ->get("/admin/tickets?status=dalam_pengerjaan&search=Server&category_id={$catIt->id}&priority=tinggi&page=2")
            ->assertOk()
            ->assertSee('<input type="hidden" name="status" value="dalam_pengerjaan"', false)
            ->assertSee($matchingNumbers[15])
            ->assertDontSee($matchingNumbers[0])
            ->assertDontSee($otherStatus->ticket_number)
            ->assertDontSee($otherCategory->ticket_number)
            ->assertDontSee($otherPriority->ticket_number);

        $filteredPage2->assertViewHas('statusTabs', function (array $tabs) use ($catIt): bool {
            foreach ($tabs as $tab) {
                $href = $tab['href'];
                if (str_contains($href, 'page=')) {
                    return false;
                }
                if (! str_contains($href, 'search=Server')
                    || ! str_contains($href, "category_id={$catIt->id}")
                    || ! str_contains($href, 'priority=tinggi')) {
                    return false;
                }
            }

            return true;
        });

        // Verify pagination link back to page 1 preserves all active filters + status
        $filteredPage2->assertViewHas('tickets', function ($paginator) use ($catIt): bool {
            $prevUrl = $paginator->previousPageUrl();

            return is_string($prevUrl)
                && str_contains($prevUrl, 'status=dalam_pengerjaan')
                && str_contains($prevUrl, 'search=Server')
                && str_contains($prevUrl, "category_id={$catIt->id}")
                && str_contains($prevUrl, 'priority=tinggi');
        });
    }

    public function test_reporter_status_tabs_filter_all_statuses_and_reset_page_on_switch(): void
    {
        [, , , $pelapor, $catIt, , $location] = $this->seedContext();
        $now = now();

        $waiting = Ticket::create([
            'ticket_number' => 'TKT-2026-5001',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Tiket Menunggu',
            'description' => 'Desc.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now,
        ]);

        $inProgressNumbers = [];
        for ($i = 1; $i <= 16; $i++) {
            $ticket = Ticket::create([
                'ticket_number' => sprintf('TKT-2026-51%02d', $i),
                'reported_by' => $pelapor->id,
                'category_id' => $catIt->id,
                'location_id' => $location->id,
                'title' => "Tiket Pengerjaan {$i}",
                'description' => 'Desc.',
                'impact' => 'Sedang',
                'safety_risk' => false,
                'status' => TicketStatus::DalamPengerjaan,
                'submitted_at' => $now->copy()->subMinutes($i),
            ]);
            $inProgressNumbers[] = $ticket->ticket_number;
        }

        $verification = Ticket::create([
            'ticket_number' => 'TKT-2026-5002',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Tiket Menunggu Verifikasi',
            'description' => 'Desc.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'status' => TicketStatus::MenungguVerifikasi,
            'submitted_at' => $now,
        ]);

        $done = Ticket::create([
            'ticket_number' => 'TKT-2026-5003',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Tiket Selesai',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'status' => TicketStatus::Selesai,
            'submitted_at' => $now,
            'completed_at' => $now,
        ]);

        $rejected = Ticket::create([
            'ticket_number' => 'TKT-2026-5004',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Tiket Ditolak',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'status' => TicketStatus::Ditolak,
            'submitted_at' => $now,
        ]);

        $this->actingAs($pelapor)
            ->get('/tickets')
            ->assertOk()
            ->assertSee('overflow-x-auto whitespace-nowrap', false)
            ->assertDontSee('name="status"', false)
            ->assertSee('Semua')
            ->assertSee('Menunggu Penugasan')
            ->assertSee('Dalam Pengerjaan')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Selesai')
            ->assertSee('Ditolak');

        // Page 2 of dalam_pengerjaan shows 16th item and tab links do not carry page=2
        $page2Response = $this->actingAs($pelapor)
            ->get('/tickets?status=dalam_pengerjaan&page=2')
            ->assertOk()
            ->assertSee($inProgressNumbers[15])
            ->assertDontSee($inProgressNumbers[0])
            ->assertDontSee($waiting->ticket_number);

        $page2Response->assertViewHas('statusTabs', function (array $tabs): bool {
            foreach ($tabs as $tab) {
                if (str_contains($tab['href'], 'page=')) {
                    return false;
                }
            }

            return count($tabs) === 6;
        });

        // Each status tab shows only matching tickets
        $this->actingAs($pelapor)
            ->get('/tickets?status=menunggu_verifikasi')
            ->assertOk()
            ->assertSee($verification->ticket_number)
            ->assertDontSee($waiting->ticket_number)
            ->assertDontSee($done->ticket_number)
            ->assertDontSee($rejected->ticket_number);

        $this->actingAs($pelapor)
            ->get('/tickets?status=ditolak')
            ->assertOk()
            ->assertSee($rejected->ticket_number)
            ->assertDontSee($waiting->ticket_number)
            ->assertDontSee($done->ticket_number);
    }

    public function test_admin_and_technician_dashboards_render_expected_kpi_card_links(): void
    {
        [$admin, $farhan] = $this->seedContext();

        $adminHtml = $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<a\s+[^>]*href="' . preg_quote(route('admin.tickets.index', ['status' => TicketStatus::MenungguPenugasan->value]), '/') . '"[^>]*>.*?Belum Diambil.*?<\/a>/s',
            $adminHtml
        );
        $this->assertMatchesRegularExpression(
            '/<a\s+[^>]*href="' . preg_quote(route('admin.tickets.index', ['status' => TicketStatus::DalamPengerjaan->value]), '/') . '"[^>]*>.*?Dalam Pengerjaan.*?<\/a>/s',
            $adminHtml
        );
        $this->assertMatchesRegularExpression(
            '/<a\s+[^>]*href="' . preg_quote(route('admin.tickets.index', ['status' => TicketStatus::MenungguVerifikasi->value]), '/') . '"[^>]*>.*?Menunggu Verifikasi.*?<\/a>/s',
            $adminHtml
        );
        $this->assertMatchesRegularExpression(
            '/<a\s+[^>]*href="' . preg_quote(route('admin.analytics.index'), '/') . '"[^>]*>.*?Kepuasan Layanan.*?<\/a>/s',
            $adminHtml
        );

        // Ensure target routes load properly
        $this->actingAs($admin)->get(route('admin.tickets.index', ['status' => TicketStatus::MenungguPenugasan->value]))->assertOk();
        $this->actingAs($admin)->get(route('admin.tickets.index', ['status' => TicketStatus::DalamPengerjaan->value]))->assertOk();
        $this->actingAs($admin)->get(route('admin.tickets.index', ['status' => TicketStatus::MenungguVerifikasi->value]))->assertOk();
        $this->actingAs($admin)->get(route('admin.analytics.index'))->assertOk();

        $techHtml = $this->actingAs($farhan)
            ->get('/technician/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<a\s+[^>]*href="' . preg_quote(route('technician.history'), '/') . '"[^>]*>.*?Tugas Selesai.*?<\/a>/s',
            $techHtml
        );
        $this->assertMatchesRegularExpression(
            '/<a\s+[^>]*href="' . preg_quote(route('technician.tickets.index', ['tab' => 'tugas-saya']), '/') . '"[^>]*>.*?Tugas Aktif.*?<\/a>/s',
            $techHtml
        );

        // Aggregate metrics without detail pages remain static <div>s, not wrapped in <a>
        $this->assertDoesNotMatchRegularExpression(
            '/<a\b[^>]*>.*?Rata-rata Selesai.*?<\/a>/s',
            $techHtml
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<a\b[^>]*>.*?Rating Pelapor.*?<\/a>/s',
            $techHtml
        );
    }

    public function test_priority_ordering_holds_under_filtered_tabs_and_within_completed_rejected_group(): void
    {
        [$admin, $farhan, , $pelapor, $catIt, , $location] = $this->seedContext();
        $now = now();

        // Active MenungguPenugasan tickets in mixed creation order
        $openNull = Ticket::create([
            'ticket_number' => 'TKT-2026-6001',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Filter Open Null',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => null,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now->copy(),
        ]);

        $openSedang = Ticket::create([
            'ticket_number' => 'TKT-2026-6002',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Filter Open Sedang',
            'description' => 'Desc.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'final_priority' => Priority::Sedang,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now->copy()->subMinutes(10),
        ]);

        $openKritis = Ticket::create([
            'ticket_number' => 'TKT-2026-6003',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Filter Open Kritis',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => Priority::Kritis,
            'status' => TicketStatus::MenungguPenugasan,
            'submitted_at' => $now->copy()->subHours(2),
        ]);

        // Completed tickets: older Kritis must appear BEFORE newer Rendah & newer Null
        $doneRendahNew = Ticket::create([
            'ticket_number' => 'TKT-2026-6101',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Done Rendah Newer',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => Priority::Rendah,
            'status' => TicketStatus::Selesai,
            'submitted_at' => $now->copy(),
            'completed_at' => $now->copy(),
        ]);

        $doneNullNew = Ticket::create([
            'ticket_number' => 'TKT-2026-6102',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Done Null Newer',
            'description' => 'Desc.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'final_priority' => null,
            'status' => TicketStatus::Selesai,
            'submitted_at' => $now->copy()->subMinute(),
            'completed_at' => $now->copy(),
        ]);

        $doneKritisOld = Ticket::create([
            'ticket_number' => 'TKT-2026-6103',
            'reported_by' => $pelapor->id,
            'category_id' => $catIt->id,
            'location_id' => $location->id,
            'title' => 'Done Kritis Older',
            'description' => 'Desc.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'final_priority' => Priority::Kritis,
            'status' => TicketStatus::Selesai,
            'submitted_at' => $now->copy()->subDays(2),
            'completed_at' => $now->copy()->subDay(),
        ]);

        $expectedOpenOrder = [
            $openKritis->ticket_number,
            $openSedang->ticket_number,
            $openNull->ticket_number,
        ];

        $this->actingAs($admin)
            ->get('/admin/tickets?status=menunggu_penugasan&category_id='.$catIt->id)
            ->assertOk()
            ->assertSeeInOrder($expectedOpenOrder);

        $this->actingAs($pelapor)
            ->get('/tickets?status=menunggu_penugasan')
            ->assertOk()
            ->assertSeeInOrder($expectedOpenOrder);

        $this->actingAs($farhan)
            ->get('/technician/tickets?tab=terbuka&category_id='.$catIt->id)
            ->assertOk()
            ->assertSeeInOrder($expectedOpenOrder);

        $expectedDoneOrder = [
            $doneKritisOld->ticket_number,
            $doneRendahNew->ticket_number,
            $doneNullNew->ticket_number,
        ];

        $this->actingAs($admin)
            ->get('/admin/tickets?status=selesai')
            ->assertOk()
            ->assertSeeInOrder($expectedDoneOrder);

        $this->actingAs($pelapor)
            ->get('/tickets?status=selesai')
            ->assertOk()
            ->assertSeeInOrder($expectedDoneOrder);
    }
}
