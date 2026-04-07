<?php

namespace App\Domain\Approvals\Queries;

use App\Domain\Approvals\Models\ApprovalPolicy;

class GetApprovalPolicy
{
    public function __invoke(int $organizationId, string $ticketType, string $priority): ?ApprovalPolicy
    {
        return ApprovalPolicy::query()
            ->where('organization_id', $organizationId)
            ->where('ticket_type', $ticketType)
            ->where('priority', $priority)
            ->where('is_active', true)
            ->first();
    }
}
