<?php

namespace App\Domain\Approvals\Actions;

use App\Domain\Approvals\Models\ApprovalPolicy;

class UpdateApprovalPolicy
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __invoke(ApprovalPolicy $policy, array $payload): ApprovalPolicy
    {
        $policy->fill($payload);
        $policy->save();

        return $policy;
    }
}
