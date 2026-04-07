<?php

namespace App\Domain\Assets\Actions;

use App\Domain\Assets\Models\Asset;
use App\Domain\Assets\Models\AssetAssignment;
use App\Domain\Shared\Enums\AssetStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AssignAsset
{
    public function __invoke(Asset $asset, User $assignee): AssetAssignment
    {
        /** @var User $actor */
        $actor = auth()->user();

        if (! $actor->hasAnyRole(['admin', 'technician'])) {
            throw DomainException::fromCode('UNAUTHORIZED');
        }

        if ($actor->organization_id !== $asset->organization_id || $assignee->organization_id !== $asset->organization_id) {
            throw DomainException::fromCode('UNAUTHORIZED');
        }

        if (! $assignee->is_active) {
            throw DomainException::fromCode('ASSET_ASSIGNEE_INVALID');
        }

        return DB::transaction(function () use ($asset, $assignee): AssetAssignment {
            $activeAssignment = AssetAssignment::query()
                ->where('asset_id', $asset->id)
                ->whereNull('released_at')
                ->lockForUpdate()
                ->first();

            if ($activeAssignment !== null) {
                throw DomainException::fromCode('ASSET_ALREADY_ASSIGNED');
            }

            $assignment = AssetAssignment::query()->create([
                'asset_id' => $asset->id,
                'assigned_to_user_id' => $assignee->id,
                'assigned_at' => now(),
            ]);

            $asset->status = AssetStatus::IN_USE;
            $asset->save();

            return $assignment;
        }, attempts: 3);
    }
}
