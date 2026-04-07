<?php

namespace App\Domain\SLA\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class SlaCalculator
{
    /**
     * @return array{first_response_due_at: CarbonImmutable, resolution_due_at: CarbonImmutable}
     */
    public function calculateDueAt(
        CarbonInterface $startedAt,
        int $firstResponseMinutes,
        int $resolutionMinutes
    ): array {
        $base = CarbonImmutable::instance($startedAt);

        return [
            'first_response_due_at' => $base->addMinutes($firstResponseMinutes),
            'resolution_due_at' => $base->addMinutes($resolutionMinutes),
        ];
    }

    public function effectiveResolutionElapsedSeconds(
        CarbonInterface $startedAt,
        CarbonInterface $endedAt,
        int $pausedTotalSeconds
    ): int {
        $elapsed = CarbonImmutable::instance($startedAt)->diffInSeconds($endedAt, absolute: true);

        return max(0, $elapsed - $pausedTotalSeconds);
    }
}
