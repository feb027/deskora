<?php

namespace App\Domain\Approvals\Queries;

use App\Domain\Approvals\Models\ApprovalRequest;
use App\Domain\Shared\Enums\ApprovalState;
use Illuminate\Database\Eloquent\Collection;

class ListPendingApprovals
{
    /**
     * @return Collection<int, ApprovalRequest>
     */
    public function __invoke(int $approverId): Collection
    {
        return ApprovalRequest::query()
            ->where('approver_id', $approverId)
            ->whereIn('state', [
                ApprovalState::PENDING_L1->value,
                ApprovalState::PENDING_L2->value,
            ])
            ->orderBy('created_at')
            ->get();
    }
}
