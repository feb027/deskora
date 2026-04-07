<?php

namespace App\Domain\Assets\Actions;

use App\Domain\Assets\Models\Asset;
use App\Domain\Assets\Models\AssetAssignment;
use App\Domain\Shared\Enums\AssetStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UnassignAsset
{
    public function __invoke(Asset $asset): AssetAssignment
    {
        /** @var User $actor */
        $actor = auth()->user();

        if (! $actor->hasAnyRole(['admin', 'technician']) || $actor->organization_id !== $asset->organization_id) {
            throw DomainException::fromCode('UNAUTHORIZED');
        }

        return DB::transaction(function () use ($asset): AssetAssignment {
            $assignment = AssetAssignment::query()
                ->where('asset_id', $asset->id)
                ->whereNull('released_at')
                ->lockForUpdate()
                ->first();

            if ($assignment === null) {
                throw DomainException::fromCode('RESOURCE_NOT_FOUND');
            }

            $assignment->released_at = now();
            $assignment->save();

            $asset->status = AssetStatus::IN_STOCK;
            $asset->save();

            return $assignment;
        }, attempts: 3);
    }
}
