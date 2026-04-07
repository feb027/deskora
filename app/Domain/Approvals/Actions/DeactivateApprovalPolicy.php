<?php

namespace App\Domain\Approvals\Actions;

use App\Domain\Approvals\Models\ApprovalPolicy;

class DeactivateApprovalPolicy
{
    public function __invoke(ApprovalPolicy $policy): ApprovalPolicy
    {
        $policy->is_active = false;
        $policy->save();

        return $policy;
    }
}
