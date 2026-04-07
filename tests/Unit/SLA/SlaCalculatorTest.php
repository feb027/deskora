<?php

namespace Tests\Unit\SLA;

use App\Domain\SLA\Services\SlaCalculator;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class SlaCalculatorTest extends TestCase
{
    public function test_calculates_first_response_and_resolution_due_at(): void
    {
        $calculator = new SlaCalculator();
        $startedAt = CarbonImmutable::parse('2026-04-07 07:00:00', 'Asia/Bangkok');

        $due = $calculator->calculateDueAt($startedAt, firstResponseMinutes: 15, resolutionMinutes: 90);

        $this->assertSame('2026-04-07 07:15:00', $due['first_response_due_at']->toDateTimeString());
        $this->assertSame('2026-04-07 08:30:00', $due['resolution_due_at']->toDateTimeString());
    }

    public function test_effective_resolution_elapsed_seconds_subtracts_paused_duration(): void
    {
        $calculator = new SlaCalculator();

        $startedAt = CarbonImmutable::parse('2026-04-07 07:00:00', 'Asia/Bangkok');
        $endedAt = CarbonImmutable::parse('2026-04-07 08:00:00', 'Asia/Bangkok');
        $pausedSeconds = 900;

        $elapsed = $calculator->effectiveResolutionElapsedSeconds($startedAt, $endedAt, $pausedSeconds);

        $this->assertSame(2700, $elapsed);
    }
}
