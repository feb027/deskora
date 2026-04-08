<?php

namespace Tests\Feature\Regression;

use App\Domain\Approvals\Models\ApprovalPolicy;
use App\Domain\Approvals\Models\ApprovalRequest;
use App\Domain\SLA\Actions\CreateSlaPolicy;
use App\Domain\Shared\Enums\ApprovalState;
use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\SLA\Models\SlaTimeline;
use App\Domain\Tickets\Actions\AssignTicket;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleJourneyRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_approver_technician_requester_journey_is_consistent(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $technician = User::factory()->create(['organization_id' => $organization->id]);
        $technician->assignRole('technician');

        $createUserResponse = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Requester Deskora',
            'email' => 'requester@deskora.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
        ]);

        $createUserResponse->assertRedirect();

        $requester = User::query()->where('email', 'requester@deskora.test')->firstOrFail();

        ApprovalPolicy::query()->create([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'high',
            'requires_approval' => true,
            'l1_approver_user_id' => $technician->id,
            'l2_approver_user_id' => $admin->id,
            'is_active' => true,
        ]);

        app(CreateSlaPolicy::class)([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'high',
            'first_response_minutes' => 15,
            'resolution_minutes' => 120,
        ]);

        $createTicketResponse = $this->actingAs($requester)->post(route('tickets.store'), [
            'title' => 'Production VPN outage',
            'description' => 'All users disconnected from VPN gateway.',
            'priority' => 'high',
            'ticket_type' => 'incident',
        ]);

        $createTicketResponse->assertRedirect();

        $ticket = Ticket::query()->where('title', 'Production VPN outage')->firstOrFail();

        $triageResponse = $this->actingAs($admin)->post(route('tickets.transitions.store', $ticket), [
            'to_status' => TicketStatus::TRIAGED->value,
            'expected_status' => TicketStatus::NEW->value,
        ]);

        $triageResponse->assertRedirect();

        $ticket->refresh();

        $this->assertSame(TicketStatus::APPROVAL_L1, $ticket->status);

        $approvalRequest = ApprovalRequest::query()
            ->where('ticket_id', $ticket->id)
            ->where('state', ApprovalState::PENDING_L1)
            ->firstOrFail();

        $this->assertDatabaseHas('sla_timelines', [
            'ticket_id' => $ticket->id,
            'state' => SlaTimelineState::ACTIVE->value,
        ]);

        $l1ApprovalResponse = $this->actingAs($technician)->post(route('approvals.decisions.store', $approvalRequest), [
            'decision' => 'approve',
            'expected_version' => 1,
        ]);

        $l1ApprovalResponse->assertRedirect();

        $ticket->refresh();
        $approvalRequest->refresh();

        $this->assertSame(TicketStatus::APPROVAL_L2, $ticket->status);
        $this->assertSame(ApprovalState::PENDING_L2, $approvalRequest->state);

        $l2ApprovalResponse = $this->actingAs($admin)->post(route('approvals.decisions.store', $approvalRequest), [
            'decision' => 'approve',
            'expected_version' => 2,
        ]);

        $l2ApprovalResponse->assertRedirect();

        $ticket->refresh();
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->status);

        $this->actingAs($admin)->app->make(AssignTicket::class)($ticket, $technician);

        $resolveResponse = $this->actingAs($technician)->post(route('tickets.transitions.store', $ticket), [
            'to_status' => TicketStatus::RESOLVED->value,
            'expected_status' => TicketStatus::IN_PROGRESS->value,
            'resolution_summary' => 'VPN gateway certificate and routing fixed.',
        ]);

        $resolveResponse->assertRedirect();

        $closeResponse = $this->actingAs($requester)->post(route('tickets.transitions.store', $ticket), [
            'to_status' => TicketStatus::CLOSED->value,
            'expected_status' => TicketStatus::RESOLVED->value,
        ]);

        $closeResponse->assertRedirect();

        $ticket->refresh();

        $this->assertSame(TicketStatus::CLOSED, $ticket->status);
        $this->assertDatabaseHas('ticket_activities', [
            'ticket_id' => $ticket->id,
            'activity_type' => 'status_changed',
        ]);

        $slaTimeline = SlaTimeline::query()->where('ticket_id', $ticket->id)->latest('id')->firstOrFail();
        $this->assertSame(SlaTimelineState::COMPLETED, $slaTimeline->state);
    }
}
