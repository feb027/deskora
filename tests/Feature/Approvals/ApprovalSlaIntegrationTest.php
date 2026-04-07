<?php

namespace Tests\Feature\Approvals;

use App\Domain\Approvals\Actions\ApproveLevel1;
use App\Domain\Approvals\Actions\ApproveLevel2;
use App\Domain\Approvals\Actions\RejectApproval;
use App\Domain\Approvals\Actions\ResubmitForApproval;
use App\Domain\Approvals\Actions\StartApprovalFlow;
use App\Domain\Approvals\Models\ApprovalPolicy;
use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\SLA\Actions\CreateSlaPolicy;
use App\Domain\SLA\Actions\StartSla;
use App\Domain\SLA\Models\SlaTimeline;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalSlaIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reject_pauses_sla_and_l2_approval_resumes_it(): void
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

        app(CreateSlaPolicy::class)([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'high',
            'first_response_minutes' => 15,
            'resolution_minutes' => 120,
        ]);

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Database migration access',
            'description' => 'Need production data patch approval',
            'ticket_type' => 'incident',
            'priority' => 'high',
            'status' => TicketStatus::TRIAGED,
            'opened_at' => CarbonImmutable::parse('2026-04-07 10:00:00', 'Asia/Bangkok'),
        ]);

        $timeline = app(StartSla::class)($ticket, CarbonImmutable::parse('2026-04-07 10:10:00', 'Asia/Bangkok'));
        $approvalRequest = app(StartApprovalFlow::class)($ticket);

        $this->actingAs($l1Approver)->app->make(RejectApproval::class)(
            $approvalRequest,
            expectedVersion: 1,
            reason: 'Need additional change plan details',
        );

        $this->assertSame(
            SlaTimelineState::PAUSED,
            $timeline->refresh()->state
        );

        $resubmitted = app(ResubmitForApproval::class)($ticket->refresh());
        $this->assertSame(
            SlaTimelineState::ACTIVE,
            SlaTimeline::query()->findOrFail($timeline->id)->state
        );

        $l2Pending = $this->actingAs($l1Approver)->app->make(ApproveLevel1::class)(
            $resubmitted,
            expectedVersion: 1
        );
        $this->actingAs($l2Approver)->app->make(ApproveLevel2::class)(
            $l2Pending,
            expectedVersion: 2
        );

        $this->assertSame(
            SlaTimelineState::ACTIVE,
            SlaTimeline::query()->findOrFail($timeline->id)->state
        );
    }
}
