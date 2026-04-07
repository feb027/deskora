<?php

namespace App\Domain\Approvals\Actions;

use App\Domain\Approvals\Models\ApprovalPolicy;

class CreateApprovalPolicy
{
    /**
     * @param  array{organization_id: int, ticket_type: string, priority: string, requires_approval?: bool, l1_approver_user_id: int, l2_approver_user_id: int, is_active?: bool}  $payload
     */
    public function __invoke(array $payload): ApprovalPolicy
    {
        return ApprovalPolicy::query()->create([
            'organization_id' => $payload['organization_id'],
            'ticket_type' => $payload['ticket_type'],
            'priority' => $payload['priority'],
            'requires_approval' => $payload['requires_approval'] ?? true,
            'l1_approver_user_id' => $payload['l1_approver_user_id'],
            'l2_approver_user_id' => $payload['l2_approver_user_id'],
            'is_active' => $payload['is_active'] ?? true,
        ]);
    }
}
