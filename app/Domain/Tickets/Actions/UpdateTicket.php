<?php

namespace App\Domain\Tickets\Actions;

use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Models\TicketActivity;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class UpdateTicket
{
    /**
     * @param  array{title: string, description: string, priority: string, ticket_type?: string}  $payload
     *
     * @throws AuthorizationException
     */
    public function __invoke(Ticket $ticket, array $payload): Ticket
    {
        /** @var User $actor */
        $actor = auth()->user();

        if (
            $actor->organization_id !== $ticket->organization_id
            || (
                ! $actor->hasRole('admin')
                && $ticket->assignee_id !== $actor->id
            )
        ) {
            throw new AuthorizationException('TICKET_UPDATE_FORBIDDEN');
        }

        return DB::transaction(function () use ($ticket, $payload, $actor): Ticket {
            $before = [
                'title' => $ticket->title,
                'description' => $ticket->description,
                'ticket_type' => $ticket->ticket_type,
                'priority' => $ticket->priority,
            ];

            $ticket->fill([
                'title' => $payload['title'],
                'description' => $payload['description'],
                'ticket_type' => $payload['ticket_type'] ?? $ticket->ticket_type,
                'priority' => $payload['priority'],
            ])->save();

            TicketActivity::query()->create([
                'ticket_id' => $ticket->id,
                'organization_id' => $ticket->organization_id,
                'actor_id' => $actor->id,
                'activity_type' => 'updated',
                'payload_json' => [
                    'before' => $before,
                    'after' => [
                        'title' => $ticket->title,
                        'description' => $ticket->description,
                        'ticket_type' => $ticket->ticket_type,
                        'priority' => $ticket->priority,
                    ],
                ],
            ]);

            return $ticket;
        });
    }
}
