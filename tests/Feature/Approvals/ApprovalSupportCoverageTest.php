<?php

namespace Tests\Feature\Approvals;

use App\Application\Workflows\TicketApprovalWorkflow;
use App\Domain\Approvals\Actions\ApproveLevel1;
use App\Domain\Approvals\Actions\CreateApprovalPolicy;
use App\Domain\Approvals\Actions\DeactivateApprovalPolicy;
use App\Domain\Approvals\Actions\UpdateApprovalPolicy;
use App\Domain\Approvals\Models\ApprovalDecision;
use App\Domain\Approvals\Queries\GetApprovalState;
use App\Domain\Approvals\Queries\ListApprovalPolicies;
use App\Domain\Approvals\Queries\ListPendingApprovals;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalSupportCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_approval_workflow_returns_null_when_policy_is_missing_or_disabled(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Policy missing case',
            'description' => 'No policy should yield null flow',
            'ticket_type' => 'incident',
            'priority' => 'low',
            'status' => TicketStatus::TRIAGED,
        ]);

        $workflow = app(TicketApprovalWorkflow::class);
        $this->assertNull($workflow->startForTicket($ticket));

        $l1 = User::factory()->create(['organization_id' => $organization->id]);
        $l1->assignRole('technician');
        $l2 = User::factory()->create(['organization_id' => $organization->id]);
        $l2->assignRole('admin');

        app(CreateApprovalPolicy::class)([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'low',
            'requires_approval' => false,
            'l1_approver_user_id' => $l1->id,
            'l2_approver_user_id' => $l2->id,
        ]);

        $this->assertNull($workflow->startForTicket($ticket->refresh()));
    }

    public function test_approval_policy_actions_and_queries_work(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $l1 = User::factory()->create(['organization_id' => $organization->id]);
        $l1->assignRole('technician');
        $l2 = User::factory()->create(['organization_id' => $organization->id]);
        $l2->assignRole('admin');

        $createPolicy = app(CreateApprovalPolicy::class);
        $updatePolicy = app(UpdateApprovalPolicy::class);
        $deactivatePolicy = app(DeactivateApprovalPolicy::class);

        $policy = $createPolicy([
            'organization_id' => $organization->id,
            'ticket_type' => 'service_request',
            'priority' => 'medium',
            'l1_approver_user_id' => $l1->id,
            'l2_approver_user_id' => $l2->id,
        ]);

        $updated = $updatePolicy($policy, [
            'priority' => 'high',
        ]);

        $this->assertSame('high', $updated->priority);
        $this->assertSame($organization->id, $updated->organization->id);
        $this->assertSame($l1->id, $updated->l1Approver->id);
        $this->assertSame($l2->id, $updated->l2Approver->id);

        $listed = app(ListApprovalPolicies::class)($organization->id);
        $this->assertCount(1, $listed);
        $this->assertSame($policy->id, $listed->first()->id);

        $deactivated = $deactivatePolicy($updated);
        $this->assertFalse($deactivated->is_active);
    }

    public function test_approval_state_and_pending_queries_return_expected_records(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $l1 = User::factory()->create(['organization_id' => $organization->id]);
        $l1->assignRole('technician');

        $l2 = User::factory()->create(['organization_id' => $organization->id]);
        $l2->assignRole('admin');

        app(CreateApprovalPolicy::class)([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'high',
            'l1_approver_user_id' => $l1->id,
            'l2_approver_user_id' => $l2->id,
        ]);

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Pending query case',
            'description' => 'Should appear in pending lists',
            'ticket_type' => 'incident',
            'priority' => 'high',
            'status' => TicketStatus::TRIAGED,
        ]);

        $approvalRequest = app(TicketApprovalWorkflow::class)->startForTicket($ticket);
        $this->assertNotNull($approvalRequest);

        $pendingL1 = app(ListPendingApprovals::class)($l1->id);
        $this->assertCount(1, $pendingL1);

        $this->actingAs($l1);
        $pendingL2Request = app(ApproveLevel1::class)($approvalRequest, expectedVersion: 1);

        $pendingL2 = app(ListPendingApprovals::class)($l2->id);
        $this->assertCount(1, $pendingL2);
        $this->assertSame($pendingL2Request->id, $pendingL2->first()->id);

        $state = app(GetApprovalState::class)($pendingL2Request->id);
        $this->assertNotNull($state);
        $this->assertNotNull($state->ticket);
        $this->assertNotNull($state->approver);
        $this->assertCount(1, $state->decisions);

        /** @var ApprovalDecision $decision */
        $decision = $state->decisions->first();
        $this->assertSame('approved', $decision->decision);
        $this->assertSame($ticket->id, $decision->ticket->id);
        $this->assertSame($l1->id, $decision->decider->id);
        $this->assertSame($pendingL2Request->id, $decision->approvalRequest->id);
    }
}
