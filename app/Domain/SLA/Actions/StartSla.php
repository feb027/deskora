<?php

namespace App\Domain\SLA\Actions;

use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\SLA\Models\SlaTimeline;
use App\Domain\SLA\Queries\GetSlaPolicy;
use App\Domain\SLA\Services\SlaCalculator;
use App\Domain\Tickets\Models\Ticket;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class StartSla
{
    public function __construct(
        private readonly GetSlaPolicy $getSlaPolicy,
        private readonly SlaCalculator $slaCalculator
    ) {}

    public function __invoke(Ticket $ticket, ?CarbonInterface $startedAt = null): SlaTimeline
    {
        return DB::transaction(function () use ($ticket, $startedAt): SlaTimeline {
            /** @var Ticket $lockedTicket */
            $lockedTicket = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            $policy = ($this->getSlaPolicy)(
                $lockedTicket->organization_id,
                $lockedTicket->ticket_type,
                $lockedTicket->priority
            );

            if ($policy === null) {
                throw DomainException::fromCode('POLICY_NOT_FOUND');
            }

            $activeTimelineExists = SlaTimeline::query()
                ->where('ticket_id', $lockedTicket->id)
                ->whereIn('state', [SlaTimelineState::ACTIVE, SlaTimelineState::PAUSED])
                ->exists();

            if ($activeTimelineExists) {
                throw DomainException::fromCode('TRANSITION_INVALID_STATE');
            }

            $start = $startedAt === null
                ? CarbonImmutable::now($lockedTicket->organization->timezone)
                : CarbonImmutable::instance($startedAt);

            $due = $this->slaCalculator->calculateDueAt(
                $start,
                $policy->first_response_minutes,
                $policy->resolution_minutes
            );

            $firstResponseStartedAt = $lockedTicket->opened_at === null
                ? $start
                : CarbonImmutable::instance($lockedTicket->opened_at);

            $firstResponseDueAt = $lockedTicket->status === TicketStatus::REOPENED
                ? null
                : $firstResponseStartedAt->addMinutes($policy->first_response_minutes);

            return SlaTimeline::query()->create([
                'organization_id' => $lockedTicket->organization_id,
                'ticket_id' => $lockedTicket->id,
                'started_at' => $start,
                'last_resumed_at' => $start,
                'first_response_due_at' => $firstResponseDueAt,
                'resolution_due_at' => $due['resolution_due_at'],
                'paused_total_seconds' => 0,
                'state' => SlaTimelineState::ACTIVE,
            ]);
        }, attempts: 3);
    }
}
