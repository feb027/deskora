<?php

namespace App\Domain\Assets\Actions;

use App\Domain\Assets\Models\Asset;
use App\Domain\Assets\Models\AssetAssignment;
use App\Domain\Shared\Enums\AssetStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Tickets\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UnlinkAssetFromTicket
{
    public function __invoke(Asset $asset, Ticket $ticket): AssetAssignment
    {
        /** @var User $actor */
        $actor = auth()->user();

        if (! $actor->hasAnyRole(['admin', 'technician'])) {
            throw DomainException::fromCode('UNAUTHORIZED');
        }

        if (
            $actor->organization_id !== $asset->organization_id ||
            $ticket->organization_id !== $asset->organization_id
        ) {
            throw DomainException::fromCode('UNAUTHORIZED');
        }

        return DB::transaction(function () use ($asset, $ticket): AssetAssignment {
            $assignment = AssetAssignment::query()
                ->where('asset_id', $asset->id)
                ->where('assigned_to_ticket_id', $ticket->id)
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
