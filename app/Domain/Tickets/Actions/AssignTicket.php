<?php

namespace App\Domain\Tickets\Actions;

use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Models\TicketActivity;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AssignTicket
{
    /**
     * @throws AuthorizationException
     */
    public function __invoke(Ticket $ticket, User $assignee): Ticket
    {
        /** @var User $actor */
        $actor = auth()->user();

        if (! $actor->hasRole('admin') || $actor->organization_id !== $ticket->organization_id) {
            throw new AuthorizationException('TICKET_ASSIGN_FORBIDDEN');
        }

        if ($assignee->is_active === false) {
            throw new RuntimeException('TRANSITION_MISSING_PRECONDITION');
        }

        return DB::transaction(function () use ($ticket, $assignee, $actor): Ticket {
            $ticket->assignee_id = $assignee->id;
            $ticket->save();

            TicketActivity::query()->create([
                'ticket_id' => $ticket->id,
                'organization_id' => $ticket->organization_id,
                'actor_id' => $actor->id,
                'activity_type' => 'assigned',
                'payload_json' => [
                    'assignee_id' => $assignee->id,
                ],
            ]);

            return $ticket;
        });
    }
}
