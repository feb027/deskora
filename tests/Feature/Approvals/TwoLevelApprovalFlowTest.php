<?php

namespace Tests\Feature\Approvals;

use App\Domain\Approvals\Actions\ApproveLevel1;
use App\Domain\Approvals\Actions\ApproveLevel2;
use App\Domain\Approvals\Actions\ResubmitForApproval;
use App\Domain\Approvals\Actions\StartApprovalFlow;
use App\Domain\Approvals\Models\ApprovalPolicy;
use App\Domain\Shared\Enums\ApprovalState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoLevelApprovalFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_run_l1_then_l2_approval_until_ticket_moves_to_in_progress(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $l1Approver = User::factory()->create(['organization_id' => $organization->id]);
        $l1Approver->assignRole('technician');

        $l2Approver = User::factory()->create(['organization_id' => $organization->id]);
        $l2Approver->assignRole('admin');

        ApprovalPolicy::query()->create([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'high',
            'requires_approval' => true,
            'l1_approver_user_id' => $l1Approver->id,
            'l2_approver_user_id' => $l2Approver->id,
            'is_active' => true,
        ]);

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Production VPN down',
            'description' => 'All users cannot connect to VPN',
            'ticket_type' => 'incident',
            'priority' => 'high',
            'status' => TicketStatus::TRIAGED,
        ]);

        $approvalRequest = app(StartApprovalFlow::class)($ticket);

        $ticket->refresh();
        $this->assertSame(TicketStatus::APPROVAL_L1, $ticket->status);
        $this->assertSame(ApprovalState::PENDING_L1, $approvalRequest->state);
        $this->assertSame($l1Approver->id, $approvalRequest->approver_id);
        $this->assertSame(1, $approvalRequest->version);

        $l1Transitioned = $this->actingAs($l1Approver)->app->make(ApproveLevel1::class)(
            $approvalRequest,
            expectedVersion: 1
        );

        $ticket->refresh();
        $this->assertSame(TicketStatus::APPROVAL_L2, $ticket->status);
        $this->assertSame(ApprovalState::PENDING_L2, $l1Transitioned->state);
        $this->assertSame($l2Approver->id, $l1Transitioned->approver_id);
        $this->assertSame(2, $l1Transitioned->version);
        $this->assertDatabaseHas('approval_decisions', [
            'approval_request_id' => $l1Transitioned->id,
            'level' => 1,
            'decision' => 'approved',
            'decider_id' => $l1Approver->id,
        ]);

        $finalized = $this->actingAs($l2Approver)->app->make(ApproveLevel2::class)(
            $l1Transitioned,
            expectedVersion: 2
        );

        $ticket->refresh();
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->status);
        $this->assertSame(ApprovalState::APPROVED, $finalized->state);
        $this->assertSame(3, $finalized->version);
        $this->assertDatabaseHas('approval_decisions', [
            'approval_request_id' => $finalized->id,
            'level' => 2,
            'decision' => 'approved',
            'decider_id' => $l2Approver->id,
        ]);
    }

    public function test_rejected_ticket_can_be_resubmitted_and_creates_fresh_l1_request(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $l1Approver = User::factory()->create(['organization_id' => $organization->id]);
        $l1Approver->assignRole('technician');

        $l2Approver = User::factory()->create(['organization_id' => $organization->id]);
        $l2Approver->assignRole('admin');

        ApprovalPolicy::query()->create([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'medium',
            'requires_approval' => true,
            'l1_approver_user_id' => $l1Approver->id,
            'l2_approver_user_id' => $l2Approver->id,
            'is_active' => true,
        ]);

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Database access request',
            'description' => 'Need temporary read access',
            'ticket_type' => 'incident',
            'priority' => 'medium',
            'status' => TicketStatus::TRIAGED,
        ]);

        $approvalRequest = app(StartApprovalFlow::class)($ticket);

        $this->actingAs($l1Approver)->app->make(\App\Domain\Approvals\Actions\RejectApproval::class)(
            $approvalRequest,
            expectedVersion: 1,
            reason: 'Missing manager justification',
        );

        $ticket->refresh();
        $this->assertSame(TicketStatus::REJECTED, $ticket->status);

        $resubmitted = app(ResubmitForApproval::class)($ticket);

        $ticket->refresh();
        $approvalRequest->refresh();

        $this->assertSame(TicketStatus::APPROVAL_L1, $ticket->status);
        $this->assertSame(ApprovalState::REJECTED, $approvalRequest->state);
        $this->assertNotSame($approvalRequest->id, $resubmitted->id);
        $this->assertSame(ApprovalState::PENDING_L1, $resubmitted->state);
        $this->assertSame(1, $resubmitted->version);
    }
}
