<?php

namespace App\Domain\Approvals\Queries;

use App\Domain\Approvals\Models\ApprovalPolicy;
use Illuminate\Database\Eloquent\Collection;

class ListApprovalPolicies
{
    /**
     * @return Collection<int, ApprovalPolicy>
     */
    public function __invoke(int $organizationId): Collection
    {
        return ApprovalPolicy::query()
            ->where('organization_id', $organizationId)
            ->orderByDesc('is_active')
            ->orderBy('ticket_type')
            ->orderBy('priority')
            ->get();
    }
}
