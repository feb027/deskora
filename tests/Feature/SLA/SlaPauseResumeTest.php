<?php

namespace Tests\Feature\SLA;

use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\SLA\Actions\CompleteSla;
use App\Domain\SLA\Actions\CreateSlaPolicy;
use App\Domain\SLA\Actions\PauseSla;
use App\Domain\SLA\Actions\ResumeSla;
use App\Domain\SLA\Actions\StartSla;
use App\Domain\SLA\Models\SlaTimeline;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlaPauseResumeTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolution_timer_can_pause_and_resume_with_accumulated_paused_seconds(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Laptop overheats',
            'description' => 'Fan runs high and temperature spikes',
            'ticket_type' => 'incident',
            'priority' => 'high',
            'status' => TicketStatus::TRIAGED,
        ]);

        app(CreateSlaPolicy::class)([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'high',
            'first_response_minutes' => 15,
            'resolution_minutes' => 60,
        ]);

        $startAt = CarbonImmutable::parse('2026-04-07 10:00:00', 'Asia/Bangkok');
        $timeline = app(StartSla::class)($ticket, $startAt);

        $pausedAt = CarbonImmutable::parse('2026-04-07 10:20:00', 'Asia/Bangkok');
        $paused = app(PauseSla::class)($timeline, $pausedAt);
        $this->assertSame(SlaTimelineState::PAUSED, $paused->state);

        $resumedAt = CarbonImmutable::parse('2026-04-07 10:35:00', 'Asia/Bangkok');
        $resumed = app(ResumeSla::class)($paused, $resumedAt);
        $this->assertSame(SlaTimelineState::ACTIVE, $resumed->state);
        $this->assertSame(900, $resumed->paused_total_seconds);

        $completedAt = CarbonImmutable::parse('2026-04-07 11:10:00', 'Asia/Bangkok');
        $completed = app(CompleteSla::class)($resumed, $completedAt);

        $this->assertSame(SlaTimelineState::COMPLETED, $completed->state);
        $this->assertDatabaseHas('sla_timelines', [
            'id' => $completed->id,
            'state' => SlaTimelineState::COMPLETED->value,
            'paused_total_seconds' => 900,
        ]);
    }
}
