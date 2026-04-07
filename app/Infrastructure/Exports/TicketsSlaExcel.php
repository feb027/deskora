<?php

namespace App\Infrastructure\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TicketsSlaExcel implements FromCollection, WithHeadings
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
            $row['status'] ?? null,
            $row['sla_state'] ?? null,
            $row['first_response_due_at'] ?? null,
            $row['resolution_due_at'] ?? null,
            $row['breached_resolution_at'] ?? null,
        ]);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Ticket', 'Status', 'SLA State', 'First Response Due', 'Resolution Due', 'Breached At'];
    }
}
