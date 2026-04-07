<?php

namespace App\Domain\SLA\Actions;

use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Exceptions\DomainException;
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

            if ($lockedTimeline->state === SlaTimelineState::COMPLETED) {
                return $lockedTimeline;
            }

            if (! in_array($lockedTimeline->state, [SlaTimelineState::ACTIVE, SlaTimelineState::PAUSED], true)) {
                throw DomainException::fromCode('TRANSITION_INVALID_STATE');
            }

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

            $effectiveResolutionDueAt = $lockedTimeline->resolution_due_at;

            if ($lockedTimeline->state === SlaTimelineState::PAUSED && $lockedTimeline->paused_at !== null) {
                $effectiveResolutionDueAt = $effectiveResolutionDueAt->addSeconds(
                    $this->wallClockDiffInSeconds($lockedTimeline->paused_at, $checkedAt)
                );
            }

            if ($lockedTimeline->breached_resolution_at === null && $checkedAt->greaterThan($effectiveResolutionDueAt)) {
                $lockedTimeline->breached_resolution_at = $checkedAt;
                $lockedTimeline->state = SlaTimelineState::BREACHED;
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
