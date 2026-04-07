<?php

namespace App\Domain\SLA\Queries;

use App\Domain\SLA\Models\SlaTimeline;
use Illuminate\Database\Eloquent\Collection;

class ListSlaBreaches
{
    /**
     * @return Collection<int, SlaTimeline>
     */
    public function __invoke(int $organizationId): Collection
    {
        return SlaTimeline::query()
            ->where('organization_id', $organizationId)
            ->whereNotNull('breached_resolution_at')
            ->latest('breached_resolution_at')
            ->get();
    }
}
