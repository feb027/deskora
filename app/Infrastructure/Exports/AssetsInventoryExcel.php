<?php

namespace App\Infrastructure\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AssetsInventoryExcel implements FromCollection, WithHeadings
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
            $row['asset_tag'] ?? null,
            $row['name'] ?? null,
            $row['category'] ?? null,
            $row['status'] ?? null,
            $row['serial_number'] ?? null,
            $row['purchase_date'] ?? null,
            $row['warranty_until'] ?? null,
        ]);
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Asset Tag', 'Name', 'Category', 'Status', 'Serial Number', 'Purchase Date', 'Warranty Until'];
    }
}
