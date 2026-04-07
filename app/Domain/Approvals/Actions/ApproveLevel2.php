<?php

namespace App\Domain\Approvals\Actions;

use App\Domain\Approvals\Models\ApprovalDecision;
use App\Domain\Approvals\Models\ApprovalRequest;
use App\Domain\Shared\Enums\ApprovalState;
use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\SLA\Actions\ResumeSla;
use App\Domain\SLA\Models\SlaTimeline;
use App\Domain\Tickets\Models\Ticket;
use App\Domain\Tickets\Models\TicketActivity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ApproveLevel2
{
    public function __construct(
        private readonly ResumeSla $resumeSla
    ) {}

    public function __invoke(ApprovalRequest|int $approvalRequest, int $expectedVersion): ApprovalRequest
    {
        /** @var User|null $actor */
        $actor = auth()->user();

        if ($actor === null) {
            throw DomainException::fromCode('UNAUTHENTICATED');
        }

        $approvalRequestId = $approvalRequest instanceof ApprovalRequest
            ? $approvalRequest->id
            : $approvalRequest;

        return DB::transaction(function () use ($approvalRequestId, $expectedVersion, $actor): ApprovalRequest {
            /** @var ApprovalRequest $lockedRequest */
            $lockedRequest = ApprovalRequest::query()
                ->lockForUpdate()
                ->findOrFail($approvalRequestId);

            if ($lockedRequest->state !== ApprovalState::PENDING_L2) {
                throw DomainException::fromCode('TRANSITION_INVALID_STATE');
            }

            if ($lockedRequest->version !== $expectedVersion) {
                throw DomainException::fromCode('STALE_VERSION');
            }

            if (
                $lockedRequest->organization_id !== $actor->organization_id
                || $lockedRequest->approver_id !== $actor->id
            ) {
                throw DomainException::fromCode('UNAUTHORIZED');
            }

            /** @var Ticket $ticket */
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($lockedRequest->ticket_id);

            ApprovalDecision::query()->create([
                'approval_request_id' => $lockedRequest->id,
                'ticket_id' => $ticket->id,
                'level' => 2,
                'decision' => 'approved',
                'decider_id' => $actor->id,
                'decided_at' => now(),
            ]);

            $lockedRequest->fill([
                'state' => ApprovalState::APPROVED,
                'version' => $lockedRequest->version + 1,
            ])->save();

            $ticket->status = TicketStatus::IN_PROGRESS;
            $ticket->save();

            $pausedTimeline = SlaTimeline::query()
                ->where('ticket_id', $ticket->id)
                ->where('state', SlaTimelineState::PAUSED)
                ->latest('id')
                ->first();

            if ($pausedTimeline !== null) {
                ($this->resumeSla)($pausedTimeline, now());
            }

            TicketActivity::query()->create([
                'ticket_id' => $ticket->id,
                'organization_id' => $ticket->organization_id,
                'actor_id' => $actor->id,
                'activity_type' => 'approval_l2_approved',
                'payload_json' => [
                    'approval_request_id' => $lockedRequest->id,
                    'version' => $lockedRequest->version,
                ],
            ]);

            return $lockedRequest->refresh();
        }, attempts: 3);
    }
}
