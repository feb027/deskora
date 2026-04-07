<?php

namespace App\Infrastructure\Exports;

use Barryvdh\DomPDF\Facade\Pdf;

class PdfReportRenderer
{
    /**
     * @param  list<string>  $headings
     * @param  list<array<int, mixed>>  $rows
     */
    public function render(string $title, array $headings, array $rows): string
    {
        return Pdf::loadView('reports.table', [
            'title' => $title,
            'headings' => $headings,
            'rows' => $rows,
            'generatedAt' => now(),
        ])
            ->setPaper('a4', 'portrait')
            ->output();
    }
}
