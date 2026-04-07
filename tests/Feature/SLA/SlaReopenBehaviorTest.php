<?php

namespace Tests\Feature\SLA;

use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\SLA\Actions\CompleteSla;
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

class SlaReopenBehaviorTest extends TestCase
{
    use RefreshDatabase;

    public function test_reopened_ticket_creates_fresh_resolution_timeline(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Access card malfunction',
            'description' => 'Card intermittently denied at entry gate',
            'ticket_type' => 'incident',
            'priority' => 'medium',
            'status' => TicketStatus::TRIAGED,
        ]);

        app(CreateSlaPolicy::class)([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'medium',
            'first_response_minutes' => 10,
            'resolution_minutes' => 120,
        ]);

        $firstStart = CarbonImmutable::parse('2026-04-07 08:00:00', 'Asia/Bangkok');
        $firstTimeline = app(StartSla::class)($ticket, $firstStart);
        app(CompleteSla::class)(
            $firstTimeline,
            CarbonImmutable::parse('2026-04-07 09:30:00', 'Asia/Bangkok')
        );

        $ticket->status = TicketStatus::REOPENED;
        $ticket->save();

        $reopenAt = CarbonImmutable::parse('2026-04-07 10:00:00', 'Asia/Bangkok');
        $secondTimeline = app(StartSla::class)($ticket, $reopenAt);

        $this->assertNotSame($firstTimeline->id, $secondTimeline->id);
        $this->assertSame(SlaTimelineState::ACTIVE, $secondTimeline->state);
        $this->assertSame($reopenAt->toDateTimeString(), $secondTimeline->started_at->toDateTimeString());
        $this->assertSame(
            $reopenAt->addMinutes(120)->toDateTimeString(),
            $secondTimeline->resolution_due_at->toDateTimeString()
        );

        $this->assertSame(1, SlaTimeline::query()->where('state', SlaTimelineState::COMPLETED)->count());
        $this->assertSame(1, SlaTimeline::query()->where('state', SlaTimelineState::ACTIVE)->count());
    }
}
