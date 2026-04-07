<?php

namespace App\Domain\Reporting\Queries;

use App\Domain\Shared\Exceptions\DomainException;
use Carbon\CarbonImmutable;

class NormalizeExportFilters
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function __invoke(string $exportType, array $filters): array
    {
        $allowedMap = [
            'tickets_summary' => ['date_from', 'date_to', 'status', 'ticket_type', 'priority', 'assignee_id'],
            'tickets_sla' => ['date_from', 'date_to', 'status', 'ticket_type', 'priority', 'assignee_id'],
            'assets_inventory' => ['date_from', 'date_to', 'asset_status'],
        ];

        $requiredMap = [
            'tickets_summary' => ['date_from', 'date_to'],
            'tickets_sla' => ['date_from', 'date_to'],
            'assets_inventory' => [],
        ];

        $allowed = $allowedMap[$exportType] ?? null;

        if ($allowed === null) {
            throw DomainException::fromCode('VALIDATION_FAILED', [
                'export_type' => ['UNSUPPORTED_EXPORT_TYPE'],
            ]);
        }

        $unknown = array_values(array_diff(array_keys($filters), $allowed));

        if ($unknown !== []) {
            throw DomainException::fromCode('VALIDATION_FAILED', [
                'filters' => ['UNKNOWN_FILTER_KEYS'],
                'unknown_keys' => $unknown,
            ]);
        }

        foreach ($requiredMap[$exportType] as $requiredKey) {
            if (! array_key_exists($requiredKey, $filters) || blank($filters[$requiredKey])) {
                throw DomainException::fromCode('VALIDATION_FAILED', [
                    $requiredKey => ['REQUIRED'],
                ]);
            }
        }

        $normalized = [];

        foreach ($filters as $key => $value) {
            if (in_array($key, ['status', 'ticket_type', 'priority', 'asset_status'], true)) {
                $normalized[$key] = $this->normalizeList($value, $key);

                continue;
            }

            if (in_array($key, ['date_from', 'date_to'], true)) {
                $normalized[$key] = $this->normalizeDate($value, $key);

                continue;
            }

            if ($key === 'assignee_id') {
                if ($value === null || $value === '') {
                    $normalized[$key] = null;

                    continue;
                }

                if (! is_numeric($value) || (int) $value <= 0) {
                    throw DomainException::fromCode('VALIDATION_FAILED', [
                        'assignee_id' => ['INVALID'],
                    ]);
                }

                $normalized[$key] = (int) $value;
            }
        }

        if (isset($normalized['date_from'], $normalized['date_to'])) {
            $from = CarbonImmutable::parse($normalized['date_from']);
            $to = CarbonImmutable::parse($normalized['date_to']);

            if ($from->greaterThan($to)) {
                throw DomainException::fromCode('VALIDATION_FAILED', [
                    'date_range' => ['INVALID_RANGE'],
                ]);
            }
        }

        ksort($normalized);

        return $normalized;
    }

    /**
     * @param  mixed  $value
     * @return list<string>
     */
    private function normalizeList(mixed $value, string $key): array
    {
        if (! is_array($value)) {
            throw DomainException::fromCode('VALIDATION_FAILED', [
                $key => ['MUST_BE_ARRAY'],
            ]);
        }

        $normalized = [];

        foreach ($value as $item) {
            if (! is_string($item) || blank($item)) {
                throw DomainException::fromCode('VALIDATION_FAILED', [
                    $key => ['INVALID_ITEM'],
                ]);
            }

            $normalized[] = trim($item);
        }

        $normalized = array_values(array_unique($normalized));
        sort($normalized);

        return $normalized;
    }

    /**
     * @param  mixed  $value
     */
    private function normalizeDate(mixed $value, string $key): string
    {
        if (! is_string($value)) {
            throw DomainException::fromCode('VALIDATION_FAILED', [
                $key => ['INVALID_DATE'],
            ]);
        }

        $date = CarbonImmutable::createFromFormat('Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw DomainException::fromCode('VALIDATION_FAILED', [
                $key => ['INVALID_DATE'],
            ]);
        }

        return $date->format('Y-m-d');
    }
}
