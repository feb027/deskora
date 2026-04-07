<?php

namespace App\Application\Workflows;

use App\Domain\Approvals\Actions\StartApprovalFlow;
use App\Domain\Approvals\Models\ApprovalRequest;
use App\Domain\Approvals\Queries\GetApprovalPolicy;
use App\Domain\Tickets\Models\Ticket;

class TicketApprovalWorkflow
{
    public function __construct(
        private readonly GetApprovalPolicy $getApprovalPolicy,
        private readonly StartApprovalFlow $startApprovalFlow
    ) {}

    public function startForTicket(Ticket $ticket): ?ApprovalRequest
    {
        $policy = ($this->getApprovalPolicy)(
            $ticket->organization_id,
            $ticket->ticket_type,
            $ticket->priority
        );

        if ($policy === null || ! $policy->requires_approval) {
            return null;
        }

        return ($this->startApprovalFlow)($ticket);
    }
}
