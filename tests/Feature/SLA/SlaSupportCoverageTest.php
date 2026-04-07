<?php

namespace Tests\Feature\SLA;

use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\SLA\Actions\CompleteSla;
use App\Domain\SLA\Actions\CreateSlaPolicy;
use App\Domain\SLA\Actions\DeactivateSlaPolicy;
use App\Domain\SLA\Actions\MarkSlaBreach;
use App\Domain\SLA\Actions\PauseSla;
use App\Domain\SLA\Actions\StartSla;
use App\Domain\SLA\Actions\UpdateSlaPolicy;
use App\Domain\SLA\Queries\GetSlaDashboardMetrics;
use App\Domain\SLA\Queries\GetSlaState;
use App\Domain\SLA\Queries\ListSlaBreaches;
use App\Domain\SLA\Queries\ListSlaPolicies;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlaSupportCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_sla_policy_actions_and_list_query_work(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $create = app(CreateSlaPolicy::class);
        $update = app(UpdateSlaPolicy::class);
        $deactivate = app(DeactivateSlaPolicy::class);

        $policy = $create([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'medium',
            'first_response_minutes' => 10,
            'resolution_minutes' => 60,
        ]);

        $updated = $update($policy, [
            'resolution_minutes' => 90,
        ]);

        $this->assertSame(90, $updated->resolution_minutes);
        $this->assertSame($organization->id, $updated->organization->id);

        $listed = app(ListSlaPolicies::class)($organization->id);
        $this->assertCount(1, $listed);
        $this->assertSame($policy->id, $listed->first()->id);

        $deactivated = $deactivate($updated);
        $this->assertFalse($deactivated->is_active);
    }

    public function test_sla_dashboard_state_and_breach_queries_return_expected_counts(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        app(CreateSlaPolicy::class)([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'high',
            'first_response_minutes' => 10,
            'resolution_minutes' => 30,
        ]);

        $ticketActive = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'SLA active',
            'description' => 'Active metric',
            'ticket_type' => 'incident',
            'priority' => 'high',
            'status' => TicketStatus::TRIAGED,
        ]);
        $activeTimeline = app(StartSla::class)(
            $ticketActive,
            CarbonImmutable::parse('2026-04-08 08:00:00', 'Asia/Bangkok')
        );

        $ticketPaused = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'SLA paused',
            'description' => 'Paused metric',
            'ticket_type' => 'incident',
            'priority' => 'high',
            'status' => TicketStatus::TRIAGED,
        ]);
        $pausedTimeline = app(StartSla::class)(
            $ticketPaused,
            CarbonImmutable::parse('2026-04-08 09:00:00', 'Asia/Bangkok')
        );
        app(PauseSla::class)(
            $pausedTimeline,
            CarbonImmutable::parse('2026-04-08 09:10:00', 'Asia/Bangkok')
        );

        $ticketCompleted = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'SLA completed',
            'description' => 'Completed metric',
            'ticket_type' => 'incident',
            'priority' => 'high',
            'status' => TicketStatus::TRIAGED,
        ]);
        $completedTimeline = app(StartSla::class)(
            $ticketCompleted,
            CarbonImmutable::parse('2026-04-08 10:00:00', 'Asia/Bangkok')
        );
        app(CompleteSla::class)(
            $completedTimeline,
            CarbonImmutable::parse('2026-04-08 10:20:00', 'Asia/Bangkok')
        );

        $ticketBreached = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'SLA breached',
            'description' => 'Breach metric',
            'ticket_type' => 'incident',
            'priority' => 'high',
            'status' => TicketStatus::TRIAGED,
        ]);
        $breachedTimeline = app(StartSla::class)(
            $ticketBreached,
            CarbonImmutable::parse('2026-04-08 11:00:00', 'Asia/Bangkok')
        );
        app(MarkSlaBreach::class)(
            $breachedTimeline,
            CarbonImmutable::parse('2026-04-08 20:00:00', 'Asia/Bangkok')
        );

        $state = app(GetSlaState::class)($ticketActive->id);
        $this->assertNotNull($state);
        $this->assertSame($activeTimeline->id, $state->id);
        $this->assertSame($organization->id, $state->organization->id);
        $this->assertSame($ticketActive->id, $state->ticket->id);

        $breaches = app(ListSlaBreaches::class)($organization->id);
        $this->assertCount(1, $breaches);
        $this->assertSame($ticketBreached->id, $breaches->first()->ticket_id);

        $metrics = app(GetSlaDashboardMetrics::class)($organization->id);
        $this->assertSame(1, $metrics['active']);
        $this->assertSame(1, $metrics['paused']);
        $this->assertSame(1, $metrics['completed']);
        $this->assertSame(1, $metrics['breached']);

        $this->assertSame(SlaTimelineState::ACTIVE, $activeTimeline->refresh()->state);
    }
}
