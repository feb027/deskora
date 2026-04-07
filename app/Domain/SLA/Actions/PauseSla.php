<?php

namespace App\Domain\SLA\Actions;

use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\SLA\Models\SlaTimeline;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class PauseSla
{
    public function __invoke(SlaTimeline|int $timeline, ?CarbonInterface $at = null): SlaTimeline
    {
        $timelineId = $timeline instanceof SlaTimeline ? $timeline->id : $timeline;

        return DB::transaction(function () use ($timelineId, $at): SlaTimeline {
            /** @var SlaTimeline $lockedTimeline */
            $lockedTimeline = SlaTimeline::query()->lockForUpdate()->findOrFail($timelineId);

            if ($lockedTimeline->state !== SlaTimelineState::ACTIVE) {
                throw DomainException::fromCode('TRANSITION_INVALID_STATE');
            }

            $pausedAt = $at === null
                ? CarbonImmutable::now($lockedTimeline->started_at->timezone)
                : CarbonImmutable::instance($at);

            $lockedTimeline->state = SlaTimelineState::PAUSED;
            $lockedTimeline->paused_at = $pausedAt;
            $lockedTimeline->save();

            return $lockedTimeline->refresh();
        }, attempts: 3);
    }
}
