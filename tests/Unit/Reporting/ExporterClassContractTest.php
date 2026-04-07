<?php

namespace Tests\Unit\Reporting;

use App\Infrastructure\Exports\AssetsInventoryExcel;
use App\Infrastructure\Exports\PdfReportRenderer;
use App\Infrastructure\Exports\TicketsSlaExcel;
use App\Infrastructure\Exports\TicketsSummaryExcel;
use Illuminate\Support\Collection;
use Tests\TestCase;

class ExporterClassContractTest extends TestCase
{
    public function test_excel_exporters_expose_headings_and_rows(): void
    {
        $summary = new TicketsSummaryExcel(new Collection([[
            'ticket_number' => 'DSK-1',
            'title' => 'VPN',
            'ticket_type' => 'incident',
            'priority' => 'high',
            'status' => 'in_progress',
            'opened_at' => '2026-04-01 10:00:00',
            'resolved_at' => null,
            'assignee' => 'tech@example.com',
        ]]));
        $this->assertCount(8, $summary->headings());
        $this->assertCount(1, $summary->collection());

        $sla = new TicketsSlaExcel(new Collection([[
            'ticket_number' => 'DSK-2',
            'status' => 'resolved',
            'sla_state' => 'completed',
            'first_response_due_at' => '2026-04-01 10:15:00',
            'resolution_due_at' => '2026-04-01 11:00:00',
            'breached_resolution_at' => null,
        ]]));
        $this->assertCount(6, $sla->headings());
        $this->assertCount(1, $sla->collection());

        $assets = new AssetsInventoryExcel(new Collection([[
            'asset_tag' => 'AST-1',
            'name' => 'Laptop',
            'category' => 'device',
            'status' => 'in_stock',
            'serial_number' => 'SN-1',
            'purchase_date' => '2026-01-01',
            'warranty_until' => '2028-01-01',
        ]]));
        $this->assertCount(7, $assets->headings());
        $this->assertCount(1, $assets->collection());
    }

    public function test_pdf_renderer_returns_binary_payload(): void
    {
        $binary = app(PdfReportRenderer::class)->render(
            title: 'Coverage PDF',
            headings: ['A', 'B'],
            rows: [[1, 2], [3, 4]]
        );

        $this->assertNotEmpty($binary);
        $this->assertStringStartsWith('%PDF', $binary);
    }
}
