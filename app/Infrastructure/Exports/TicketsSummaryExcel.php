<?php

namespace App\Infrastructure\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TicketsSummaryExcel implements FromCollection, WithHeadings
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function __construct(
        private readonly Collection $rows
    ) {}

    /**
     * @return Collection<int, array<int, mixed>>
     */
    public function collection(): Collection
    {
        return $this->rows->map(static fn (array $row): array => [
            $row['ticket_number'] ?? null,
            $row['title'] ?? null,
            $row['ticket_type'] ?? null,
            $row['priority'] ?? null,
            $row['status'] ?? null,
            $row['opened_at'] ?? null,
            $row['resolved_at'] ?? null,
            $row['assignee'] ?? null,
        ]);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Ticket', 'Title', 'Type', 'Priority', 'Status', 'Opened At', 'Resolved At', 'Assignee'];
    }
}
