<?php

namespace App\Domain\Approvals\Queries;

use App\Domain\Approvals\Models\ApprovalRequest;

class GetApprovalState
{
    public function __invoke(int $approvalRequestId): ?ApprovalRequest
    {
        return ApprovalRequest::query()
            ->with(['ticket', 'approver', 'decisions'])
            ->find($approvalRequestId);
    }
}
