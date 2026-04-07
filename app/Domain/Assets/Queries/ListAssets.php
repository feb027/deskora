<?php

namespace App\Domain\Assets\Queries;

use App\Domain\Assets\Models\Asset;
use Illuminate\Database\Eloquent\Collection;

class ListAssets
{
    /**
     * @param  array{status?: string|null, category?: string|null, search?: string|null}  $filters
     * @return Collection<int, Asset>
     */
    public function __invoke(int $organizationId, array $filters = []): Collection
    {
        $query = Asset::query()
            ->where('organization_id', $organizationId);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);

            $query->where(function ($nested) use ($search): void {
                $nested
                    ->where('asset_tag', 'like', '%'.$search.'%')
                    ->orWhere('name', 'like', '%'.$search.'%')
                    ->orWhere('serial_number', 'like', '%'.$search.'%');
            });
        }

        return $query
            ->orderBy('asset_tag')
            ->get();
    }
}
