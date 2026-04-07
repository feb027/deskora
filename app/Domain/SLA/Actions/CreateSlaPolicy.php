<?php

namespace App\Domain\SLA\Actions;

use App\Domain\SLA\Models\SlaPolicy;

class CreateSlaPolicy
{
    /**
     * @param  array{organization_id: int, ticket_type: string, priority: string, first_response_minutes: int, resolution_minutes: int, is_active?: bool}  $payload
     */
    public function __invoke(array $payload): SlaPolicy
    {
        return SlaPolicy::query()->create([
            'organization_id' => $payload['organization_id'],
            'ticket_type' => $payload['ticket_type'],
            'priority' => $payload['priority'],
            'first_response_minutes' => $payload['first_response_minutes'],
            'resolution_minutes' => $payload['resolution_minutes'],
            'is_active' => $payload['is_active'] ?? true,
        ]);
    }
}
