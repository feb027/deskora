<?php

namespace App\Domain\SLA\Actions;

use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\SLA\Models\SlaTimeline;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class CompleteSla
{
    public function __invoke(SlaTimeline|int $timeline, ?CarbonInterface $at = null): SlaTimeline
    {
        $timelineId = $timeline instanceof SlaTimeline ? $timeline->id : $timeline;

        return DB::transaction(function () use ($timelineId, $at): SlaTimeline {
            /** @var SlaTimeline $lockedTimeline */
            $lockedTimeline = SlaTimeline::query()->lockForUpdate()->findOrFail($timelineId);

            if (! in_array($lockedTimeline->state, [SlaTimelineState::ACTIVE, SlaTimelineState::PAUSED], true)) {
                throw DomainException::fromCode('TRANSITION_INVALID_STATE');
            }

            $completedAt = $at === null
                ? CarbonImmutable::now($lockedTimeline->started_at->timezone)
                : CarbonImmutable::instance($at);

            if ($lockedTimeline->state === SlaTimelineState::PAUSED && $lockedTimeline->paused_at !== null) {
                $pausedSeconds = $this->wallClockDiffInSeconds(
                    $lockedTimeline->paused_at,
                    $completedAt
                );
                $lockedTimeline->paused_total_seconds += $pausedSeconds;
                $lockedTimeline->resolution_due_at = $lockedTimeline->resolution_due_at->addSeconds($pausedSeconds);
                $lockedTimeline->paused_at = null;
            }

            $lockedTimeline->state = SlaTimelineState::COMPLETED;
            $lockedTimeline->completed_at = $completedAt;

            if (
                $lockedTimeline->resolution_due_at !== null
                && $completedAt->greaterThan($lockedTimeline->resolution_due_at)
                && $lockedTimeline->breached_resolution_at === null
            ) {
                $lockedTimeline->breached_resolution_at = $completedAt;
            }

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
