<?php

namespace Tests\Feature\Tickets;

use App\Domain\Approvals\Actions\StartApprovalFlow;
use App\Domain\Approvals\Models\ApprovalPolicy;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketAuthorizationBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_index_for_user_only_returns_own_tickets(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $userA = User::factory()->create(['organization_id' => $organization->id]);
        $userA->assignRole('user');

        $userB = User::factory()->create(['organization_id' => $organization->id]);
        $userB->assignRole('user');

        $ticketA = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $userA->id,
            'title' => 'Own ticket',
            'description' => 'Visible to requester',
            'priority' => 'low',
            'status' => TicketStatus::NEW,
        ]);

        Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $userB->id,
            'title' => 'Other ticket',
            'description' => 'Should not be visible',
            'priority' => 'high',
            'status' => TicketStatus::NEW,
        ]);

        $response = $this->actingAs($userA)->get(route('tickets.index'));
        $response->assertOk();

        $ticketIds = collect($response->inertiaProps('tickets'))->pluck('id')->all();

        $this->assertSame([$ticketA->id], $ticketIds);
    }

    public function test_non_admin_cannot_create_ticket_for_other_requester(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $target = User::factory()->create(['organization_id' => $organization->id]);
        $target->assignRole('user');

        $response = $this->actingAs($requester)->post(route('tickets.store'), [
            'title' => 'Spoofed requester ticket',
            'description' => 'Attempting impersonation',
            'ticket_type' => 'incident',
            'priority' => 'medium',
            'requester_id' => $target->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['requester_id']);
    }

    public function test_admin_cannot_create_ticket_for_requester_from_other_organization(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $orgA->id]);
        $admin->assignRole('admin');

        $crossOrgRequester = User::factory()->create(['organization_id' => $orgB->id]);
        $crossOrgRequester->assignRole('user');

        $response = $this->actingAs($admin)->post(route('tickets.store'), [
            'title' => 'Cross org requester ticket',
            'description' => 'Should be blocked',
            'ticket_type' => 'incident',
            'priority' => 'high',
            'requester_id' => $crossOrgRequester->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['requester_id']);
    }

    public function test_transition_triaged_to_in_progress_forbidden_for_requester(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Needs review',
            'description' => 'Requester should not advance triaged ticket',
            'priority' => 'high',
            'status' => TicketStatus::TRIAGED,
        ]);

        $response = $this->actingAs($requester)->post(route('tickets.transitions.store', $ticket), [
            'to_status' => TicketStatus::IN_PROGRESS->value,
            'expected_status' => TicketStatus::TRIAGED->value,
        ]);

        $response->assertForbidden();
    }

    public function test_transition_to_approval_l1_is_blocked_from_ticket_transition_endpoint(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Approval route misuse',
            'description' => 'Transition endpoint should not move to approval states directly',
            'priority' => 'medium',
            'status' => TicketStatus::TRIAGED,
        ]);

        $response = $this->actingAs($admin)->post(route('tickets.transitions.store', $ticket), [
            'to_status' => TicketStatus::APPROVAL_L1->value,
            'expected_status' => TicketStatus::TRIAGED->value,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['to_status']);
    }

    public function test_transition_rejects_stale_expected_status(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Stale transition guard',
            'description' => 'Must reject stale expected status payload',
            'priority' => 'low',
            'status' => TicketStatus::NEW,
        ]);

        $response = $this->actingAs($admin)->post(route('tickets.transitions.store', $ticket), [
            'to_status' => TicketStatus::TRIAGED->value,
            'expected_status' => TicketStatus::TRIAGED->value,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['expected_status']);
    }

    public function test_technician_approver_can_view_ticket_assigned_for_approval(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $technicianApprover = User::factory()->create(['organization_id' => $organization->id]);
        $technicianApprover->assignRole('technician');

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        ApprovalPolicy::query()->create([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'high',
            'requires_approval' => true,
            'l1_approver_user_id' => $technicianApprover->id,
            'l2_approver_user_id' => $admin->id,
            'is_active' => true,
        ]);

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Approval visibility scope',
            'description' => 'Approver should access ticket context.',
            'priority' => 'high',
            'ticket_type' => 'incident',
            'status' => TicketStatus::TRIAGED,
        ]);

        app(StartApprovalFlow::class)($ticket);

        $index = $this->actingAs($technicianApprover)->get(route('tickets.index'));
        $index->assertOk();

        $ticketIds = collect($index->inertiaProps('tickets'))->pluck('id')->all();
        $this->assertContains($ticket->id, $ticketIds);

        $this->actingAs($technicianApprover)
            ->get(route('tickets.show', $ticket))
            ->assertOk();
    }
}
