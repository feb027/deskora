<?php

namespace App\Domain\SLA\Queries;

use App\Domain\SLA\Models\SlaPolicy;
use Illuminate\Database\Eloquent\Collection;

class ListSlaPolicies
{
    /**
     * @return Collection<int, SlaPolicy>
     */
    public function __invoke(int $organizationId): Collection
    {
        return SlaPolicy::query()
            ->where('organization_id', $organizationId)
            ->orderByDesc('is_active')
            ->orderBy('ticket_type')
            ->orderBy('priority')
            ->get();
    }
}
