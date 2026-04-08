<?php

namespace App\Application\Workflows;

use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\SLA\Actions\CompleteSla;
use App\Domain\SLA\Actions\PauseSla;
use App\Domain\SLA\Actions\ResumeSla;
use App\Domain\SLA\Actions\StartSla;
use App\Domain\SLA\Queries\GetSlaState;
use App\Domain\Tickets\Models\Ticket;

class TicketLifecycleWorkflow
{
    public function __construct(
        private readonly StartSla $startSla,
        private readonly GetSlaState $getSlaState,
        private readonly PauseSla $pauseSla,
        private readonly ResumeSla $resumeSla,
        private readonly CompleteSla $completeSla,
        private readonly TicketApprovalWorkflow $ticketApprovalWorkflow
    ) {}

    public function afterTransition(Ticket $ticket, TicketStatus $from, TicketStatus $to): void
    {
        if ($to === TicketStatus::TRIAGED) {
            $this->startSlaIfConfigured($ticket);
            $this->ticketApprovalWorkflow->startForTicket($ticket->refresh());

            return;
        }

        if (
            $to === TicketStatus::WAITING_USER
            || $to === TicketStatus::WAITING_VENDOR
        ) {
            $timeline = ($this->getSlaState)($ticket->id);

            if ($timeline !== null && $timeline->state === SlaTimelineState::ACTIVE) {
                ($this->pauseSla)($timeline, now());
            }

            return;
        }

        if (
            $to === TicketStatus::IN_PROGRESS
            && in_array($from, [TicketStatus::WAITING_USER, TicketStatus::WAITING_VENDOR], true)
        ) {
            $timeline = ($this->getSlaState)($ticket->id);

            if ($timeline !== null && $timeline->state === SlaTimelineState::PAUSED) {
                ($this->resumeSla)($timeline, now());
            }

            return;
        }

        if ($to === TicketStatus::RESOLVED) {
            $timeline = ($this->getSlaState)($ticket->id);

            if (
                $timeline !== null
                && in_array($timeline->state, [SlaTimelineState::ACTIVE, SlaTimelineState::PAUSED], true)
            ) {
                ($this->completeSla)($timeline, now());
            }
        }
    }

    private function startSlaIfConfigured(Ticket $ticket): void
    {
        try {
            ($this->startSla)($ticket->refresh(), now());
        } catch (DomainException $exception) {
            if (in_array($exception->domainCode, ['POLICY_NOT_FOUND', 'TRANSITION_INVALID_STATE'], true)) {
                return;
            }

            throw $exception;
        }
    }
}
