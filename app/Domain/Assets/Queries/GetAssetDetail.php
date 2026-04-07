<?php

namespace App\Domain\Assets\Queries;

use App\Domain\Assets\Models\Asset;

class GetAssetDetail
{
    public function __invoke(int $organizationId, int $assetId): ?Asset
    {
        return Asset::query()
            ->where('organization_id', $organizationId)
            ->whereKey($assetId)
            ->with([
                'activeAssignment.assignedUser',
                'activeAssignment.assignedTicket',
            ])
            ->first();
    }
}
