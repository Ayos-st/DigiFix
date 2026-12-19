<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Division;
use App\Models\Feedback;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\TicketAiAnalysis;
use App\Models\TicketAssignment;
use App\Models\TicketAttachment;
use App\Models\TicketCategory;
use App\Models\TicketClaim;
use App\Models\TicketStatusLog;
use App\Models\TicketWorkLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaAndSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_twelve_tables_exist(): void
    {
        $tables = [
            'divisions',
            'users',
            'ticket_categories',
            'locations',
            'tickets',
            'ticket_ai_analyses',
            'ticket_claims',
            'ticket_assignments',
            'ticket_status_logs',
            'ticket_work_logs',
            'ticket_attachments',
            'feedbacks',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Table {$table} should exist.");
        }
    }

    public function test_seeders_populate_consistent_master_data_and_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, Division::count());
        $this->assertSame(5, TicketCategory::count());
        $this->assertSame(6, Location::count());
        $this->assertSame(7, User::count());

        $admin = User::where('email', 'ilham@digision.id')->firstOrFail();
        $this->assertSame('Ilham', $admin->name);
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertSame('EMP-001', $admin->employee_code);
        $this->assertSame('DIV-OPR', $admin->division->division_code);
        $this->assertTrue(Hash::check('ilham123', $admin->password));

        $technician = User::where('email', 'farhan@digision.id')->firstOrFail();
        $this->assertSame('Farhan', $technician->name);
        $this->assertSame(Role::Teknisi, $technician->role);
        $this->assertSame('AC & Listrik', $technician->specialization);
        $this->assertTrue(Hash::check('farhan123', $technician->password));

        $reporter = User::where('email', 'fikri@digision.id')->firstOrFail();
        $this->assertSame('Fikri', $reporter->name);
        $this->assertSame(Role::Pelapor, $reporter->role);
        $this->assertSame('DIV-KEU', $reporter->division->division_code);
        $this->assertTrue(Hash::check('fikri123', $reporter->password));
    }

    public function test_ticket_relations_and_enum_casts_work(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('role', Role::Admin->value)->firstOrFail();
        $technician = User::where('role', Role::Teknisi->value)->firstOrFail();
        $reporter = User::where('role', Role::Pelapor->value)->firstOrFail();
        $category = TicketCategory::where('name', 'AC & Tata Udara')->firstOrFail();
        $location = Location::firstOrFail();

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0001',
            'reported_by' => $reporter->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_name' => 'AC Daikin 2PK',
            'title' => 'AC Ruang Server Bocor',
            'description' => 'Air menetes di dekat rak server.',
            'impact' => 'Tinggi',
            'safety_risk' => true,
            'ai_priority' => Priority::Kritis,
            'final_priority' => Priority::Kritis,
            'priority_set_at' => now(),
            'status' => TicketStatus::Selesai,
            'submitted_at' => now()->subHours(3),
            'completed_at' => now(),
        ]);

        TicketAiAnalysis::create([
            'ticket_id' => $ticket->id,
            'provider' => 'test',
            'model_name' => 'test-model',
            'recommended_priority' => Priority::Kritis,
            'rationale' => 'Risiko korsleting di ruang server.',
            'processing_status' => 'success',
            'duration_ms' => 420,
        ]);

        TicketClaim::create([
            'ticket_id' => $ticket->id,
            'technician_id' => $technician->id,
            'note' => 'Siap cek unit.',
            'status' => ClaimStatus::Approved,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        TicketAssignment::create([
            'ticket_id' => $ticket->id,
            'technician_id' => $technician->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subHours(2),
            'ended_at' => now(),
        ]);

        TicketStatusLog::create([
            'ticket_id' => $ticket->id,
            'from_status' => TicketStatus::MenungguPenugasan,
            'to_status' => TicketStatus::DalamPengerjaan,
            'changed_by' => $admin->id,
        ]);

        TicketWorkLog::create([
            'ticket_id' => $ticket->id,
            'technician_id' => $technician->id,
            'work_description' => 'Membersihkan saluran pembuangan AC.',
            'result' => 'Kebocoran teratasi.',
        ]);

        TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'uploaded_by' => $reporter->id,
            'path' => 'attachments/test.jpg',
            'original_name' => 'foto.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 102400,
        ]);

        Feedback::create([
            'ticket_id' => $ticket->id,
            'submitted_by' => $reporter->id,
            'rating_response_time' => 5,
            'rating_quality' => 5,
            'rating_technician' => 5,
            'rating_communication' => 4,
            'overall_rating' => 4.8,
            'comment' => 'Penanganan cepat.',
        ]);

        $ticket->refresh();

        $this->assertSame(Priority::Kritis, $ticket->ai_priority);
        $this->assertSame(Priority::Kritis, $ticket->final_priority);
        $this->assertSame(TicketStatus::Selesai, $ticket->status);
        $this->assertSame($reporter->id, $ticket->reporter->id);
        $this->assertSame($category->id, $ticket->category->id);
        $this->assertSame($location->id, $ticket->location->id);
        $this->assertCount(1, $ticket->aiAnalyses);
        $this->assertSame(ClaimStatus::Approved, $ticket->claims->first()->status);
        $this->assertCount(1, $ticket->assignments);
        $this->assertCount(1, $ticket->statusLogs);
        $this->assertCount(1, $ticket->workLogs);
        $this->assertCount(1, $ticket->attachments);
        $this->assertSame('4.8', $ticket->feedback->overall_rating);
    }
}
