<?php

namespace App\Domain\SLA\Queries;

use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\SLA\Models\SlaTimeline;

class GetSlaDashboardMetrics
{
    /**
     * @return array<string, int>
     */
    public function __invoke(int $organizationId): array
    {
        return [
            'active' => SlaTimeline::query()
                ->where('organization_id', $organizationId)
                ->where('state', SlaTimelineState::ACTIVE)
                ->count(),
            'paused' => SlaTimeline::query()
                ->where('organization_id', $organizationId)
                ->where('state', SlaTimelineState::PAUSED)
                ->count(),
            'breached' => SlaTimeline::query()
                ->where('organization_id', $organizationId)
                ->whereNotNull('breached_resolution_at')
                ->count(),
            'completed' => SlaTimeline::query()
                ->where('organization_id', $organizationId)
                ->where('state', SlaTimelineState::COMPLETED)
                ->count(),
        ];
    }
}
