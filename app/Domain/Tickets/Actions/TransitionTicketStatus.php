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

        if ($actor->organization_id !== $ticket->organization_id) {
            throw new AuthorizationException('TICKET_CROSS_ORG_FORBIDDEN');
        }

        $to = is_string($toStatus) ? TicketStatus::from($toStatus) : $toStatus;
        $from = $ticket->status instanceof TicketStatus ? $ticket->status : TicketStatus::from($ticket->status);

        TicketTransitionPolicy::assertCanTransition($actor, $ticket, $to, $context);

        return DB::transaction(function () use ($ticket, $actor, $from, $to, $context): Ticket {
            $ticket->status = $to;

            if ($to === TicketStatus::TRIAGED) {
                $ticket->triaged_at = now();
            }
            if ($to === TicketStatus::RESOLVED) {
                $ticket->resolved_at = now();
            }
            if ($to === TicketStatus::CLOSED) {
                $ticket->closed_at = now();
            }

            $ticket->save();

            TicketActivity::query()->create([
                'ticket_id' => $ticket->id,
                'organization_id' => $ticket->organization_id,
                'actor_id' => $actor->id,
                'activity_type' => 'status_changed',
                'payload_json' => [
                    'from' => $from->value,
                    'to' => $to->value,
                    'context' => $context,
                ],
            ]);

            return $ticket;
        });
    }
}
