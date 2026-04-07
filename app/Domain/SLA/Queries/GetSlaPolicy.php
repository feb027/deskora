<?php

namespace App\Domain\SLA\Queries;

use App\Domain\SLA\Models\SlaPolicy;

class GetSlaPolicy
{
    public function __invoke(int $organizationId, string $ticketType, string $priority): ?SlaPolicy
    {
        return SlaPolicy::query()
            ->where('organization_id', $organizationId)
            ->where('ticket_type', $ticketType)
            ->where('priority', $priority)
            ->where('is_active', true)
            ->first();
    }
}
