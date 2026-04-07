<?php

namespace App\Domain\Tickets\Actions;

use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Models\TicketActivity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateTicket
{
    /**
     * @param  array{title: string, description: string, priority: string, ticket_type?: string, requester_id?: int|null}  $payload
     */
    public function __invoke(array $payload): Ticket
    {
        /** @var User $actor */
        $actor = auth()->user();

        return DB::transaction(function () use ($payload, $actor): Ticket {
            $ticket = Ticket::query()->create([
                'organization_id' => $actor->organization_id,
                'ticket_number' => $this->generateTicketNumber(),
                'requester_id' => $payload['requester_id'] ?? $actor->id,
                'ticket_type' => $payload['ticket_type'] ?? 'incident',
                'title' => $payload['title'],
                'description' => $payload['description'],
                'priority' => $payload['priority'],
                'status' => TicketStatus::NEW,
                'opened_at' => now(),
            ]);

            TicketActivity::query()->create([
                'ticket_id' => $ticket->id,
                'organization_id' => $ticket->organization_id,
                'actor_id' => $actor->id,
                'activity_type' => 'created',
                'payload_json' => [
                    'status' => TicketStatus::NEW->value,
                    'priority' => $ticket->priority,
                    'ticket_type' => $ticket->ticket_type,
                ],
            ]);

            return $ticket;
        });
    }

    private function generateTicketNumber(): string
    {
        return sprintf('DSK-%s-%04d', now()->format('YmdHis'), random_int(0, 9999));
    }
}
