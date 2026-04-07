<?php

namespace App\Domain\Approvals\Actions;

use App\Domain\Approvals\Models\ApprovalRequest;
use App\Domain\Approvals\Queries\GetApprovalPolicy;
use App\Domain\Shared\Enums\ApprovalState;
use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\SLA\Actions\ResumeSla;
use App\Domain\SLA\Models\SlaTimeline;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Models\TicketActivity;
use Illuminate\Support\Facades\DB;

class StartApprovalFlow
{
    public function __construct(
        private readonly GetApprovalPolicy $getApprovalPolicy,
        private readonly ApproverResolver $approverResolver,
        private readonly ResumeSla $resumeSla
    ) {}

    public function __invoke(Ticket $ticket): ApprovalRequest
    {
        return DB::transaction(function () use ($ticket): ApprovalRequest {
            /** @var Ticket $lockedTicket */
            $lockedTicket = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            $policy = ($this->getApprovalPolicy)(
                $lockedTicket->organization_id,
                $lockedTicket->ticket_type,
                $lockedTicket->priority
            );

            if ($policy === null || ! $policy->requires_approval) {
                throw DomainException::fromCode('POLICY_NOT_FOUND');
            }

            $l1Approver = $this->approverResolver->resolveConfiguredOrFallback(
                $lockedTicket->organization_id,
                $policy->l1_approver_user_id
            );

            $approvalRequest = ApprovalRequest::query()->create([
                'organization_id' => $lockedTicket->organization_id,
                'ticket_id' => $lockedTicket->id,
                'level' => 1,
                'approver_id' => $l1Approver->id,
                'state' => ApprovalState::PENDING_L1,
                'version' => 1,
            ]);

            $lockedTicket->status = TicketStatus::APPROVAL_L1;
            $lockedTicket->save();

            $pausedTimeline = SlaTimeline::query()
                ->where('ticket_id', $lockedTicket->id)
                ->where('state', SlaTimelineState::PAUSED)
                ->latest('id')
                ->first();

            if ($pausedTimeline !== null) {
                ($this->resumeSla)($pausedTimeline, now());
            }

            TicketActivity::query()->create([
                'ticket_id' => $lockedTicket->id,
                'organization_id' => $lockedTicket->organization_id,
                'actor_id' => null,
                'activity_type' => 'approval_started',
                'payload_json' => [
                    'approval_request_id' => $approvalRequest->id,
                    'state' => $approvalRequest->state->value,
                    'approver_id' => $approvalRequest->approver_id,
                ],
            ]);

            return $approvalRequest;
        }, attempts: 3);
    }
}
