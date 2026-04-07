<?php

namespace App\Domain\SLA\Actions;

use App\Domain\SLA\Models\SlaPolicy;

class DeactivateSlaPolicy
{
    public function __invoke(SlaPolicy $policy): SlaPolicy
    {
        $policy->is_active = false;
        $policy->save();

        return $policy;
    }
}
