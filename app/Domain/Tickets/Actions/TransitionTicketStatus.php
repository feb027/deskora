<?php

namespace App\Domain\Tickets\Actions;

use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Models\TicketActivity;
use App\Domain\Tickets\Policies\TicketTransitionPolicy;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransitionTicketStatus
{
    /**
     * @param  array<string, mixed>  $context
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function __invoke(Ticket $ticket, TicketStatus|string $toStatus, array $context = []): Ticket
    {
        /** @var User $actor */
        $actor = auth()->user();

        $to = is_string($toStatus) ? TicketStatus::from($toStatus) : $toStatus;
        $expectedStatus = (string) ($context['expected_status'] ?? '');

        if ($expectedStatus === '') {
            throw ValidationException::withMessages([
                'expected_status' => ['TRANSITION_INVALID_STATE'],
            ]);
        }

        return DB::transaction(function () use ($ticket, $actor, $to, $context, $expectedStatus): Ticket {
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($actor->organization_id !== $lockedTicket->organization_id) {
                throw new AuthorizationException('TICKET_CROSS_ORG_FORBIDDEN');
            }

            $from = $lockedTicket->status instanceof TicketStatus
                ? $lockedTicket->status
                : TicketStatus::from($lockedTicket->status);

            if ($expectedStatus !== $from->value) {
                throw ValidationException::withMessages([
                    'expected_status' => ['TRANSITION_INVALID_STATE'],
                ]);
            }

            TicketTransitionPolicy::assertCanTransition($actor, $lockedTicket, $to, $context);

            $lockedTicket->status = $to;

            if ($to === TicketStatus::TRIAGED) {
                $lockedTicket->triaged_at = now();
            }
            if ($to === TicketStatus::RESOLVED) {
                $lockedTicket->resolved_at = now();
            }
            if ($to === TicketStatus::CLOSED) {
                $lockedTicket->closed_at = now();
            }

            $lockedTicket->save();

            TicketActivity::query()->create([
                'ticket_id' => $lockedTicket->id,
                'organization_id' => $lockedTicket->organization_id,
                'actor_id' => $actor->id,
                'activity_type' => 'status_changed',
                'payload_json' => [
                    'from' => $from->value,
                    'to' => $to->value,
                    'context' => $context,
                ],
            ]);

            return $lockedTicket;
        });
    }
}
