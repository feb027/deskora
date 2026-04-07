<?php

namespace App\Domain\SLA\Actions;

use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\SLA\Models\SlaTimeline;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ResumeSla
{
    public function __invoke(SlaTimeline|int $timeline, ?CarbonInterface $at = null): SlaTimeline
    {
        $timelineId = $timeline instanceof SlaTimeline ? $timeline->id : $timeline;

        return DB::transaction(function () use ($timelineId, $at): SlaTimeline {
            /** @var SlaTimeline $lockedTimeline */
            $lockedTimeline = SlaTimeline::query()->lockForUpdate()->findOrFail($timelineId);

            if ($lockedTimeline->state !== SlaTimelineState::PAUSED || $lockedTimeline->paused_at === null) {
                throw DomainException::fromCode('TRANSITION_INVALID_STATE');
            }

            $resumedAt = $at === null
                ? CarbonImmutable::now($lockedTimeline->started_at->timezone)
                : CarbonImmutable::instance($at);

            $pausedSeconds = $this->wallClockDiffInSeconds(
                $lockedTimeline->paused_at,
                $resumedAt
            );
            $lockedTimeline->paused_total_seconds += $pausedSeconds;
            $lockedTimeline->resolution_due_at = $lockedTimeline->resolution_due_at->addSeconds($pausedSeconds);
            $lockedTimeline->paused_at = null;
            $lockedTimeline->last_resumed_at = $resumedAt;
            $lockedTimeline->state = SlaTimelineState::ACTIVE;
            $lockedTimeline->save();

            return $lockedTimeline->refresh();
        }, attempts: 3);
    }

    private function wallClockDiffInSeconds(CarbonInterface $from, CarbonInterface $to): int
    {
        $fromLocal = CarbonImmutable::parse($from->toDateTimeString());
        $toLocal = CarbonImmutable::parse($to->toDateTimeString());

        return $fromLocal->diffInSeconds($toLocal, absolute: true);
    }
}
