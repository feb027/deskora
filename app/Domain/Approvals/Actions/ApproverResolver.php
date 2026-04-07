<?php

namespace App\Domain\Approvals\Actions;

use App\Domain\Shared\Exceptions\DomainException;
use App\Models\User;

class ApproverResolver
{
    public function resolveConfiguredOrFallback(int $organizationId, int $configuredUserId): User
    {
        $configured = User::query()
            ->whereKey($configuredUserId)
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->first();

        if ($configured !== null) {
            return $configured;
        }

        return $this->resolveFallbackAdmin($organizationId);
    }

    /**
     * @param  list<int>  $excludeUserIds
     */
    public function resolveFallbackAdmin(int $organizationId, array $excludeUserIds = []): User
    {
        $query = User::query()
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->whereHas('roles', function ($builder): void {
                $builder
                    ->where('name', 'admin')
                    ->where('guard_name', 'web');
            })
            ->orderBy('id');

        if ($excludeUserIds !== []) {
            $query->whereNotIn('id', $excludeUserIds);
        }

        $fallbackApprover = $query->first();

        if ($fallbackApprover === null) {
            throw DomainException::fromCode('APPROVER_UNAVAILABLE');
        }

        return $fallbackApprover;
    }
}
