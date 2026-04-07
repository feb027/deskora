<?php

namespace Tests\Feature\Approvals;

use App\Domain\Approvals\Actions\ApproveLevel1;
use App\Domain\Approvals\Actions\StartApprovalFlow;
use App\Domain\Approvals\Models\ApprovalPolicy;
use App\Domain\Shared\Enums\ApprovalState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_approve_l1_rejects_stale_version_submission(): void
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
            'title' => 'Firewall change request',
            'description' => 'Need emergency allow-list update',
            'ticket_type' => 'incident',
            'priority' => 'high',
            'status' => TicketStatus::TRIAGED,
        ]);

        $approvalRequest = app(StartApprovalFlow::class)($ticket);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('STALE_VERSION');

        $this->actingAs($l1Approver)->app->make(ApproveLevel1::class)(
            $approvalRequest,
            expectedVersion: 0
        );

        $approvalRequest->refresh();

        $this->assertSame(ApprovalState::PENDING_L1, $approvalRequest->state);
        $this->assertSame(1, $approvalRequest->version);
    }
}
