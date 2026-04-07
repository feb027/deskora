<?php

namespace App\Domain\Reporting\Actions;

use App\Domain\Reporting\Models\ExportJob;
use App\Domain\Reporting\Queries\BuildExportDatasetQuery;
use App\Domain\Shared\Enums\ExportJobStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Exports\AssetsInventoryExcel;
use App\Infrastructure\Exports\PdfReportRenderer;
use App\Infrastructure\Exports\TicketsSlaExcel;
use App\Infrastructure\Exports\TicketsSummaryExcel;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;

class RunExport
{
    public function __construct(
        private readonly BuildExportDatasetQuery $buildExportDatasetQuery,
        private readonly PdfReportRenderer $pdfReportRenderer
    ) {}

    public function __invoke(ExportJob $exportJob): ExportJob
    {
        $exportJob = ExportJob::query()->findOrFail($exportJob->id);

        if (
            $exportJob->status !== ExportJobStatus::QUEUED &&
            $exportJob->status !== ExportJobStatus::PROCESSING
        ) {
            return $exportJob;
        }

        $exportJob->status = ExportJobStatus::PROCESSING;
        $exportJob->save();

        $rows = ($this->buildExportDatasetQuery)($exportJob);
        $path = $this->buildPath($exportJob);

        if ($exportJob->file_format === 'pdf') {
            $pdfPayload = $this->toPdfPayload($exportJob->export_type, $rows->all());
            $binary = $this->pdfReportRenderer->render(
                title: $pdfPayload['title'],
                headings: $pdfPayload['headings'],
                rows: $pdfPayload['rows']
            );

            Storage::disk($exportJob->file_disk)->put($path, $binary);
        } else {
            $stored = Excel::store($this->buildExcelExporter($exportJob->export_type, $rows), $path, $exportJob->file_disk);

            if (! $stored) {
                throw new RuntimeException('EXPORT_STORE_FAILED');
            }
        }

        $exportJob->status = ExportJobStatus::COMPLETED;
        $exportJob->file_path = $path;
        $exportJob->error_message = null;
        $exportJob->attempt_count += 1;
        $exportJob->expires_at = now()->addDays(7);
        $exportJob->save();

        return $exportJob->refresh();
    }

    private function buildPath(ExportJob $exportJob): string
    {
        return sprintf(
            'exports/%d/export-%d-%s.%s',
            $exportJob->organization_id,
            $exportJob->id,
            now()->format('YmdHis'),
            $exportJob->file_format
        );
    }

    private function buildExcelExporter(string $exportType, $rows): object
    {
        return match ($exportType) {
            'tickets_summary' => new TicketsSummaryExcel($rows),
            'tickets_sla' => new TicketsSlaExcel($rows),
            'assets_inventory' => new AssetsInventoryExcel($rows),
            default => throw DomainException::fromCode('VALIDATION_FAILED', [
                'export_type' => ['UNSUPPORTED_EXPORT_TYPE'],
            ]),
        };
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{title: string, headings: list<string>, rows: list<array<int, mixed>>}
     */
    private function toPdfPayload(string $exportType, array $rows): array
    {
        return match ($exportType) {
            'tickets_summary' => [
                'title' => 'Tickets Summary',
                'headings' => ['Ticket', 'Title', 'Type', 'Priority', 'Status', 'Opened At', 'Resolved At', 'Assignee'],
                'rows' => array_map(static fn (array $row): array => [
                    $row['ticket_number'] ?? null,
                    $row['title'] ?? null,
                    $row['ticket_type'] ?? null,
                    $row['priority'] ?? null,
                    $row['status'] ?? null,
                    $row['opened_at'] ?? null,
                    $row['resolved_at'] ?? null,
                    $row['assignee'] ?? null,
                ], $rows),
            ],
            'tickets_sla' => [
                'title' => 'Tickets SLA',
                'headings' => ['Ticket', 'Status', 'SLA State', 'First Response Due', 'Resolution Due', 'Breached At'],
                'rows' => array_map(static fn (array $row): array => [
                    $row['ticket_number'] ?? null,
                    $row['status'] ?? null,
                    $row['sla_state'] ?? null,
                    $row['first_response_due_at'] ?? null,
                    $row['resolution_due_at'] ?? null,
                    $row['breached_resolution_at'] ?? null,
                ], $rows),
            ],
            'assets_inventory' => [
                'title' => 'Assets Inventory',
                'headings' => ['Asset Tag', 'Name', 'Category', 'Status', 'Serial Number', 'Purchase Date', 'Warranty Until'],
                'rows' => array_map(static fn (array $row): array => [
                    $row['asset_tag'] ?? null,
                    $row['name'] ?? null,
                    $row['category'] ?? null,
                    $row['status'] ?? null,
                    $row['serial_number'] ?? null,
                    $row['purchase_date'] ?? null,
                    $row['warranty_until'] ?? null,
                ], $rows),
            ],
            default => throw DomainException::fromCode('VALIDATION_FAILED', [
                'export_type' => ['UNSUPPORTED_EXPORT_TYPE'],
            ]),
        };
    }
}
