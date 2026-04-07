<?php

namespace App\Domain\Assets\Queries;

use App\Domain\Assets\Models\Asset;
use App\Domain\Assets\Models\AssetAssignment;
use Illuminate\Database\Eloquent\Collection;

class GetAssetHistory
{
    /**
     * @return Collection<int, AssetAssignment>
     */
    public function __invoke(int $organizationId, int $assetId): Collection
    {
        $assetExists = Asset::query()
            ->where('organization_id', $organizationId)
            ->whereKey($assetId)
            ->exists();

        if (! $assetExists) {
            return new Collection();
        }

        return AssetAssignment::query()
            ->where('asset_id', $assetId)
            ->with(['assignedUser', 'assignedTicket'])
            ->orderByDesc('assigned_at')
            ->get();
    }
}
