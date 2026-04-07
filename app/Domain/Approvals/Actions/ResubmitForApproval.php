<?php

namespace App\Domain\Approvals\Actions;

use App\Domain\Approvals\Models\ApprovalRequest;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Models\TicketActivity;
use Illuminate\Support\Facades\DB;

class ResubmitForApproval
{
    public function __construct(
        private readonly StartApprovalFlow $startApprovalFlow
    ) {}

    public function __invoke(Ticket $ticket): ApprovalRequest
    {
        DB::transaction(function () use ($ticket): void {
            /** @var Ticket $lockedTicket */
            $lockedTicket = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            if ($lockedTicket->status !== TicketStatus::REJECTED) {
                throw DomainException::fromCode('TRANSITION_INVALID_STATE');
            }

            $lockedTicket->status = TicketStatus::TRIAGED;
            $lockedTicket->save();

            TicketActivity::query()->create([
                'ticket_id' => $lockedTicket->id,
                'organization_id' => $lockedTicket->organization_id,
                'actor_id' => auth()->id(),
                'activity_type' => 'approval_resubmitted',
                'payload_json' => [
                    'from' => TicketStatus::REJECTED->value,
                    'to' => TicketStatus::TRIAGED->value,
                ],
            ]);
        }, attempts: 3);

        /** @var Ticket $freshTicket */
        $freshTicket = $ticket->refresh();

        return ($this->startApprovalFlow)($freshTicket);
    }
}
