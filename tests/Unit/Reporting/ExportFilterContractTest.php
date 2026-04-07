<?php

namespace Tests\Unit\Reporting;

use App\Domain\Reporting\Queries\NormalizeExportFilters;
use App\Domain\Shared\Exceptions\DomainException;
use Tests\TestCase;

class ExportFilterContractTest extends TestCase
{
    public function test_unknown_filter_keys_return_validation_failed(): void
    {
        try {
            app(NormalizeExportFilters::class)(
                exportType: 'tickets_summary',
                filters: [
                    'date_from' => '2026-04-01',
                    'date_to' => '2026-04-30',
                    'unexpected' => 'value',
                ]
            );

            $this->fail('Expected validation exception for unknown key.');
        } catch (DomainException $exception) {
            $this->assertSame('VALIDATION_FAILED', $exception->domainCode);
        }
    }

    public function test_tickets_export_requires_date_range(): void
    {
        try {
            app(NormalizeExportFilters::class)(
                exportType: 'tickets_sla',
                filters: [
                    'status' => ['resolved'],
                ]
            );

            $this->fail('Expected validation exception for missing date range.');
        } catch (DomainException $exception) {
            $this->assertSame('VALIDATION_FAILED', $exception->domainCode);
        }
    }

    public function test_arrays_are_normalized_unique_and_sorted(): void
    {
        $normalized = app(NormalizeExportFilters::class)(
            exportType: 'tickets_summary',
            filters: [
                'date_from' => '2026-04-01',
                'date_to' => '2026-04-30',
                'status' => ['resolved', 'in_progress', 'resolved'],
                'priority' => ['high', 'low', 'high'],
            ]
        );

        $this->assertSame(['in_progress', 'resolved'], $normalized['status']);
        $this->assertSame(['high', 'low'], $normalized['priority']);
    }
}
