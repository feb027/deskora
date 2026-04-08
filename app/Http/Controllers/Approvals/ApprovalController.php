<?php

namespace App\Http\Controllers\Approvals;

use App\Domain\Approvals\Actions\ApproveLevel1;
use App\Domain\Approvals\Actions\ApproveLevel2;
use App\Domain\Approvals\Actions\RejectApproval;
use App\Domain\Approvals\Models\ApprovalRequest;
use App\Domain\Approvals\Queries\GetApprovalState;
use App\Domain\Approvals\Queries\ListPendingApprovals;
use App\Domain\Shared\Enums\ApprovalState;
use App\Domain\Shared\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalController extends Controller
{
    public function pending(Request $request, ListPendingApprovals $listPendingApprovals): Response
    {
        $actor = $request->user();

        if (! $actor->hasAnyRole(['admin', 'technician'])) {
            abort(403);
        }

        $approvals = $listPendingApprovals($actor->id)
            ->load(['ticket.requester:id,name,email', 'decisions.decider:id,name,email'])
            ->map(fn (ApprovalRequest $approvalRequest): array => $this->serializeApproval($approvalRequest))
            ->values();

        return Inertia::render('modules/approvals/pages/PendingApprovalsPage', [
            'approvals' => $approvals,
        ]);
    }

    public function show(Request $request, ApprovalRequest $approvalRequest, GetApprovalState $getApprovalState): Response
    {
        $actor = $request->user();

        $loaded = $getApprovalState($approvalRequest->id);

        if ($loaded === null || $loaded->organization_id !== $actor->organization_id) {
            abort(404);
        }

        if (! $actor->hasRole('admin') && $loaded->approver_id !== $actor->id) {
            abort(403);
        }

        return Inertia::render('modules/approvals/pages/ApprovalDecisionPage', [
            'approval' => $this->serializeApproval($loaded),
        ]);
    }

    public function decide(
        Request $request,
        ApprovalRequest $approvalRequest,
        ApproveLevel1 $approveLevel1,
        ApproveLevel2 $approveLevel2,
        RejectApproval $rejectApproval
    ): RedirectResponse {
        $actor = $request->user();

        if (! $actor->hasAnyRole(['admin', 'technician']) || $actor->organization_id !== $approvalRequest->organization_id) {
            abort(403);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'expected_version' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            if ($validated['decision'] === 'approve') {
                if ($approvalRequest->state === ApprovalState::PENDING_L1) {
                    $approveLevel1($approvalRequest, (int) $validated['expected_version']);
                } elseif ($approvalRequest->state === ApprovalState::PENDING_L2) {
                    $approveLevel2($approvalRequest, (int) $validated['expected_version']);
                } else {
                    return back()->withErrors(['approval' => 'TRANSITION_INVALID_STATE']);
                }
            } else {
                $rejectApproval(
                    $approvalRequest,
                    (int) $validated['expected_version'],
                    (string) ($validated['reason'] ?? '')
                );
            }
        } catch (DomainException $exception) {
            return back()->withErrors(['approval' => $exception->domainCode]);
        }

        return back()->with('status', 'approval-decision-saved');
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeApproval(ApprovalRequest $approvalRequest): array
    {
        return [
            'id' => $approvalRequest->id,
            'ticket_id' => $approvalRequest->ticket_id,
            'level' => $approvalRequest->level,
            'state' => $approvalRequest->state->value,
            'approver_id' => $approvalRequest->approver_id,
            'version' => $approvalRequest->version,
            'due_at' => optional($approvalRequest->due_at)->toIso8601String(),
            'ticket' => $approvalRequest->ticket?->only([
                'id',
                'ticket_number',
                'title',
                'priority',
                'ticket_type',
                'status',
                'requester_id',
            ]),
            'decisions' => $approvalRequest->decisions
                ->map(static fn ($decision): array => [
                    'id' => $decision->id,
                    'level' => $decision->level,
                    'decision' => $decision->decision,
                    'reason' => $decision->reason,
                    'decider' => $decision->decider?->only(['id', 'name', 'email']),
                    'decided_at' => optional($decision->decided_at)->toIso8601String(),
                ])
                ->values(),
            'created_at' => optional($approvalRequest->created_at)->toIso8601String(),
            'updated_at' => optional($approvalRequest->updated_at)->toIso8601String(),
        ];
    }
}
