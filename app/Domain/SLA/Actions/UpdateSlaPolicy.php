<?php

namespace App\Domain\SLA\Actions;

use App\Domain\SLA\Models\SlaPolicy;

class UpdateSlaPolicy
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __invoke(SlaPolicy $policy, array $payload): SlaPolicy
    {
        $policy->fill($payload);
        $policy->save();

        return $policy;
    }
}
