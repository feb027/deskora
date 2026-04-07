<?php

namespace App\Domain\SLA\Actions;

use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\SLA\Models\SlaTimeline;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class MarkSlaBreach
{
    public function __invoke(SlaTimeline|int $timeline, ?CarbonInterface $at = null): SlaTimeline
    {
        $timelineId = $timeline instanceof SlaTimeline ? $timeline->id : $timeline;

        return DB::transaction(function () use ($timelineId, $at): SlaTimeline {
            /** @var SlaTimeline $lockedTimeline */
            $lockedTimeline = SlaTimeline::query()->lockForUpdate()->findOrFail($timelineId);

            $checkedAt = $at === null
                ? CarbonImmutable::now($lockedTimeline->started_at->timezone)
                : CarbonImmutable::instance($at);

            if (
                $lockedTimeline->first_response_due_at !== null
                && $lockedTimeline->breached_first_response_at === null
                && $checkedAt->greaterThan($lockedTimeline->first_response_due_at)
            ) {
                $lockedTimeline->breached_first_response_at = $checkedAt;
            }

            if (
                $lockedTimeline->breached_resolution_at === null
                && $checkedAt->greaterThan($lockedTimeline->resolution_due_at)
            ) {
                $lockedTimeline->breached_resolution_at = $checkedAt;
                $lockedTimeline->state = SlaTimelineState::BREACHED;
            }

            $lockedTimeline->save();

            return $lockedTimeline->refresh();
        }, attempts: 3);
    }
}
