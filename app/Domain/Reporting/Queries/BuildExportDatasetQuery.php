<?php

namespace App\Domain\Reporting\Queries;

use App\Domain\Assets\Models\Asset;
use App\Domain\Reporting\Models\ExportJob;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Tickets\Models\Ticket;
use Illuminate\Support\Collection;

class BuildExportDatasetQuery
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function __invoke(ExportJob $exportJob): Collection
    {
        return match ($exportJob->export_type) {
            'tickets_summary' => $this->ticketsSummary($exportJob),
            'tickets_sla' => $this->ticketsSla($exportJob),
            'assets_inventory' => $this->assetsInventory($exportJob),
            default => throw DomainException::fromCode('VALIDATION_FAILED', [
                'export_type' => ['UNSUPPORTED_EXPORT_TYPE'],
            ]),
        };
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function ticketsSummary(ExportJob $exportJob): Collection
    {
        $filters = $exportJob->filters_json;

        $query = Ticket::query()
            ->where('organization_id', $exportJob->organization_id)
            ->with('assignee:id,email');

        $this->applyTicketFilters($query, $filters);
        $this->applyTechnicianScope($query, $exportJob);

        return $query
            ->orderBy('id')
            ->get()
            ->map(static function (Ticket $ticket): array {
                return [
                    'ticket_number' => $ticket->ticket_number,
                    'title' => $ticket->title,
                    'ticket_type' => $ticket->ticket_type,
                    'priority' => $ticket->priority,
                    'status' => $ticket->status->value,
                    'opened_at' => optional($ticket->opened_at)->toDateTimeString(),
                    'resolved_at' => optional($ticket->resolved_at)->toDateTimeString(),
                    'assignee' => $ticket->assignee?->email,
                ];
            })
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function ticketsSla(ExportJob $exportJob): Collection
    {
        $filters = $exportJob->filters_json;

        $query = Ticket::query()
            ->where('organization_id', $exportJob->organization_id);

        $this->applyTicketFilters($query, $filters);
        $this->applyTechnicianScope($query, $exportJob);

        return $query
            ->with('latestSlaTimeline')
            ->orderBy('id')
            ->get()
            ->map(static function (Ticket $ticket): array {
                $latestTimeline = $ticket->latestSlaTimeline;

                return [
                    'ticket_number' => $ticket->ticket_number,
                    'status' => $ticket->status->value,
                    'sla_state' => $latestTimeline?->state?->value,
                    'first_response_due_at' => optional($latestTimeline?->first_response_due_at)->toDateTimeString(),
                    'resolution_due_at' => optional($latestTimeline?->resolution_due_at)->toDateTimeString(),
                    'breached_resolution_at' => optional($latestTimeline?->breached_resolution_at)->toDateTimeString(),
                ];
            })
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function assetsInventory(ExportJob $exportJob): Collection
    {
        $filters = $exportJob->filters_json;

        $query = Asset::query()
            ->where('organization_id', $exportJob->organization_id);

        if (! empty($filters['asset_status'])) {
            $query->whereIn('status', $filters['asset_status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query
            ->orderBy('asset_tag')
            ->get()
            ->map(static function (Asset $asset): array {
                return [
                    'asset_tag' => $asset->asset_tag,
                    'name' => $asset->name,
                    'category' => $asset->category,
                    'status' => $asset->status->value,
                    'serial_number' => $asset->serial_number,
                    'purchase_date' => optional($asset->purchase_date)->format('Y-m-d'),
                    'warranty_until' => optional($asset->warranty_until)->format('Y-m-d'),
                ];
            })
            ->values();
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Ticket>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyTicketFilters($query, array $filters): void
    {
        if (! empty($filters['date_from'])) {
            $query->whereDate('opened_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('opened_at', '<=', $filters['date_to']);
        }

        if (! empty($filters['status'])) {
            $query->whereIn('status', $filters['status']);
        }

        if (! empty($filters['ticket_type'])) {
            $query->whereIn('ticket_type', $filters['ticket_type']);
        }

        if (! empty($filters['priority'])) {
            $query->whereIn('priority', $filters['priority']);
        }

        if (array_key_exists('assignee_id', $filters) && ! empty($filters['assignee_id'])) {
            $query->where('assignee_id', (int) $filters['assignee_id']);
        }
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Ticket>  $query
     */
    private function applyTechnicianScope($query, ExportJob $exportJob): void
    {
        $requester = $exportJob->requestedBy()->first();

        if ($requester === null) {
            throw DomainException::fromCode('RESOURCE_NOT_FOUND');
        }

        if ($requester->hasRole('technician') && ! $requester->hasRole('admin')) {
            $query->where('assignee_id', $requester->id);
        }
    }
}
