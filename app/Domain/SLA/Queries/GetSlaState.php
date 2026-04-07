<?php

namespace App\Domain\SLA\Queries;

use App\Domain\SLA\Models\SlaTimeline;

class GetSlaState
{
    public function __invoke(int $ticketId): ?SlaTimeline
    {
        return SlaTimeline::query()
            ->where('ticket_id', $ticketId)
            ->latest('id')
            ->first();
    }
}
