<?php

namespace App\Domain\Assets\Actions;

use App\Domain\Assets\Models\Asset;
use App\Domain\Assets\Models\AssetAssignment;
use App\Domain\Shared\Enums\AssetStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Models\User;

class ChangeAssetStatus
{
    public function __invoke(Asset $asset, AssetStatus $status): Asset
    {
        /** @var User $actor */
        $actor = auth()->user();

        if (! $actor->hasAnyRole(['admin', 'technician']) || $actor->organization_id !== $asset->organization_id) {
            throw DomainException::fromCode('UNAUTHORIZED');
        }

        if ($status === AssetStatus::IN_STOCK) {
            $hasActiveAssignment = AssetAssignment::query()
                ->where('asset_id', $asset->id)
                ->whereNull('released_at')
                ->exists();

            if ($hasActiveAssignment) {
                throw DomainException::fromCode('VALIDATION_FAILED', [
                    'status' => ['ASSET_STILL_ASSIGNED'],
                ]);
            }
        }

        $asset->status = $status;
        $asset->save();

        return $asset;
    }
}
