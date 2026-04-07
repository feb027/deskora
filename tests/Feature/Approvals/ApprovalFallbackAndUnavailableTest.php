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

class ApprovalFallbackAndUnavailableTest extends TestCase
{
    use RefreshDatabase;

    public function test_l2_approver_falls_back_to_admin_if_same_as_l1(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $primaryApprover = User::factory()->create(['organization_id' => $organization->id]);
        $primaryApprover->assignRole('technician');

        $fallbackAdmin = User::factory()->create(['organization_id' => $organization->id]);
        $fallbackAdmin->assignRole('admin');

        ApprovalPolicy::query()->create([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'low',
            'requires_approval' => true,
            'l1_approver_user_id' => $primaryApprover->id,
            'l2_approver_user_id' => $primaryApprover->id,
            'is_active' => true,
        ]);

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Standard software install',
            'description' => 'Install approved internal tool',
            'ticket_type' => 'incident',
            'priority' => 'low',
            'status' => TicketStatus::TRIAGED,
        ]);

        $approvalRequest = app(StartApprovalFlow::class)($ticket);

        $this->assertSame(ApprovalState::PENDING_L1, $approvalRequest->state);
        $this->assertSame($primaryApprover->id, $approvalRequest->approver_id);

        $pendingL2 = $this->actingAs($primaryApprover)->app->make(ApproveLevel1::class)(
            $approvalRequest,
            expectedVersion: 1
        );

        $this->assertSame(ApprovalState::PENDING_L2, $pendingL2->state);
        $this->assertSame($fallbackAdmin->id, $pendingL2->approver_id);
    }

    public function test_start_approval_throws_if_no_active_fallback_admin_exists(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $inactiveApprover = User::factory()->create([
            'organization_id' => $organization->id,
            'is_active' => false,
        ]);
        $inactiveApprover->assignRole('technician');

        ApprovalPolicy::query()->create([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'critical',
            'requires_approval' => true,
            'l1_approver_user_id' => $inactiveApprover->id,
            'l2_approver_user_id' => $inactiveApprover->id,
            'is_active' => true,
        ]);

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Emergency production rollback',
            'description' => 'Need urgent emergency rollback approval',
            'ticket_type' => 'incident',
            'priority' => 'critical',
            'status' => TicketStatus::TRIAGED,
        ]);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('APPROVER_UNAVAILABLE');

        app(StartApprovalFlow::class)($ticket);
    }
}
