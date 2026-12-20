<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\TicketStatus;
use App\Models\Division;
use App\Models\Feedback;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketCategory;
use App\Models\TicketClaim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthorizationAndPoliciesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_redirects_according_to_user_role(): void
    {
        $admin = User::factory()->admin()->create();
        $teknisi = User::factory()->teknisi()->create();
        $pelapor = User::factory()->pelapor()->create();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertRedirect(route('admin.dashboard', absolute: false));

        $this->actingAs($teknisi)
            ->get('/dashboard')
            ->assertRedirect(route('technician.dashboard', absolute: false));

        $this->actingAs($pelapor)
            ->get('/dashboard')
            ->assertRedirect(route('tickets.index', absolute: false));
    }

    public function test_role_middleware_enforces_route_access(): void
    {
        $admin = User::factory()->admin()->create();
        $teknisi = User::factory()->teknisi()->create();
        $pelapor = User::factory()->pelapor()->create();

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/technician/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/tickets')->assertForbidden();

        $this->actingAs($teknisi)->get('/technician/dashboard')->assertOk();
        $this->actingAs($teknisi)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($teknisi)->get('/tickets')->assertForbidden();

        $this->actingAs($pelapor)->get('/tickets')->assertOk();
        $this->actingAs($pelapor)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($pelapor)->get('/technician/dashboard')->assertForbidden();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $inactive = User::factory()->pelapor()->inactive()->create();

        $response = $this->from('/login')->post('/login', [
            'email' => $inactive->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_logged_in_user_is_logged_out_by_role_middleware(): void
    {
        $pelapor = User::factory()->pelapor()->inactive()->create();

        $response = $this->actingAs($pelapor)->get('/tickets');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_ticket_policy_rules_match_access_matrix(): void
    {
        $division = Division::create([
            'division_code' => 'DIV-TST',
            'name' => 'Divisi Test',
            'is_active' => true,
        ]);
        $category = TicketCategory::create(['name' => 'IT & Perangkat', 'is_active' => true]);
        $location = Location::create(['name' => 'Ruang Server', 'building' => 'Gedung Utama', 'is_active' => true]);

        $admin = User::factory()->admin()->create(['division_id' => $division->id]);
        $teknisi1 = User::factory()->teknisi()->create(['division_id' => $division->id]);
        $teknisi2 = User::factory()->teknisi()->create(['division_id' => $division->id]);
        $pelapor1 = User::factory()->pelapor()->create(['division_id' => $division->id]);
        $pelapor2 = User::factory()->pelapor()->create(['division_id' => $division->id]);

        // Only Pelapor can create tickets
        $this->assertTrue(Gate::forUser($pelapor1)->allows('create', Ticket::class));
        $this->assertFalse(Gate::forUser($admin)->allows('create', Ticket::class));
        $this->assertFalse(Gate::forUser($teknisi1)->allows('create', Ticket::class));

        $openTicket = Ticket::create([
            'ticket_number' => 'TKT-2026-0001',
            'reported_by' => $pelapor1->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'Printer macet',
            'description' => 'Paper jam terus.',
            'impact' => 'Sedang',
            'safety_risk' => false,
            'status' => TicketStatus::MenungguPenugasan,
        ]);

        // View rules on open ticket
        $this->assertTrue(Gate::forUser($admin)->allows('view', $openTicket));
        $this->assertTrue(Gate::forUser($pelapor1)->allows('view', $openTicket));
        $this->assertFalse(Gate::forUser($pelapor2)->allows('view', $openTicket));
        $this->assertTrue(Gate::forUser($teknisi1)->allows('view', $openTicket));

        // Claim & AI & Priority & Assign
        $this->assertTrue(Gate::forUser($teknisi1)->allows('claim', $openTicket));
        $this->assertFalse(Gate::forUser($pelapor1)->allows('claim', $openTicket));
        $this->assertTrue(Gate::forUser($admin)->allows('viewAiAnalysis', $openTicket));
        $this->assertFalse(Gate::forUser($teknisi1)->allows('viewAiAnalysis', $openTicket));
        $this->assertFalse(Gate::forUser($pelapor1)->allows('viewAiAnalysis', $openTicket));
        $this->assertTrue(Gate::forUser($admin)->allows('setPriority', $openTicket));
        $this->assertFalse(Gate::forUser($teknisi1)->allows('setPriority', $openTicket));
        $this->assertTrue(Gate::forUser($admin)->allows('assign', $openTicket));

        // Assign to teknisi1 and move to DalamPengerjaan
        $openTicket->update(['status' => TicketStatus::DalamPengerjaan]);
        TicketAssignment::create([
            'ticket_id' => $openTicket->id,
            'technician_id' => $teknisi1->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $this->assertTrue(Gate::forUser($teknisi1)->allows('viewActiveTask', $openTicket));
        $this->assertFalse(Gate::forUser($teknisi2)->allows('viewActiveTask', $openTicket));
        $this->assertFalse(Gate::forUser($teknisi2)->allows('view', $openTicket));
        $this->assertTrue(Gate::forUser($teknisi1)->allows('updateProgress', $openTicket));
        $this->assertFalse(Gate::forUser($teknisi2)->allows('updateProgress', $openTicket));
        $this->assertTrue(Gate::forUser($teknisi1)->allows('requestVerification', $openTicket));
        $this->assertFalse(Gate::forUser($admin)->allows('verify', $openTicket));

        $openTicket->update(['status' => TicketStatus::MenungguVerifikasi]);
        $this->assertTrue(Gate::forUser($admin)->allows('verify', $openTicket));
        $this->assertFalse(Gate::forUser($teknisi1)->allows('verify', $openTicket));
    }

    public function test_claim_and_feedback_policies_enforce_workflow_constraints(): void
    {
        $category = TicketCategory::create(['name' => 'Listrik & Penerangan', 'is_active' => true]);
        $location = Location::create(['name' => 'Lobby', 'building' => 'Gedung Utama', 'is_active' => true]);

        $admin = User::factory()->admin()->create();
        $teknisi = User::factory()->teknisi()->create();
        $pelapor1 = User::factory()->pelapor()->create();
        $pelapor2 = User::factory()->pelapor()->create();

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-2026-0002',
            'reported_by' => $pelapor1->id,
            'category_id' => $category->id,
            'location_id' => $location->id,
            'title' => 'Lampu mati',
            'description' => 'Lampu lobby padam.',
            'impact' => 'Rendah',
            'safety_risk' => false,
            'status' => TicketStatus::MenungguPenugasan,
        ]);

        $this->assertTrue(Gate::forUser($teknisi)->allows('create', [TicketClaim::class, $ticket]));
        $this->assertFalse(Gate::forUser($pelapor1)->allows('create', [TicketClaim::class, $ticket]));

        $claim = TicketClaim::create([
            'ticket_id' => $ticket->id,
            'technician_id' => $teknisi->id,
            'status' => ClaimStatus::Pending,
        ]);

        $this->assertTrue(Gate::forUser($admin)->allows('approve', $claim));
        $this->assertTrue(Gate::forUser($admin)->allows('reject', $claim));
        $this->assertFalse(Gate::forUser($teknisi)->allows('approve', $claim));

        // Feedback policy: only reporter of Selesai ticket without existing feedback
        $this->assertFalse(Gate::forUser($pelapor1)->allows('create', [Feedback::class, $ticket]));

        $ticket->update(['status' => TicketStatus::Selesai, 'completed_at' => now()]);
        $this->assertTrue(Gate::forUser($pelapor1)->allows('create', [Feedback::class, $ticket]));
        $this->assertFalse(Gate::forUser($pelapor2)->allows('create', [Feedback::class, $ticket]));
        $this->assertFalse(Gate::forUser($admin)->allows('create', [Feedback::class, $ticket]));

        Feedback::create([
            'ticket_id' => $ticket->id,
            'submitted_by' => $pelapor1->id,
            'rating_response_time' => 5,
            'rating_quality' => 5,
            'rating_technician' => 5,
            'rating_communication' => 5,
            'overall_rating' => 5.0,
        ]);

        $this->assertFalse(Gate::forUser($pelapor1)->allows('create', [Feedback::class, $ticket]));
    }
}
