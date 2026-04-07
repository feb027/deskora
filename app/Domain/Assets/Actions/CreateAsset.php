<?php

namespace App\Domain\Assets\Actions;

use App\Domain\Assets\Models\Asset;
use App\Domain\Shared\Enums\AssetStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Models\User;

class CreateAsset
{
    /**
     * @param  array{asset_tag: string, name: string, category: string, serial_number?: string|null, purchase_date?: string|null, warranty_until?: string|null, status?: string|null}  $payload
     */
    public function __invoke(array $payload): Asset
    {
        /** @var User $actor */
        $actor = auth()->user();

        if (! $actor->hasAnyRole(['admin', 'technician'])) {
            throw DomainException::fromCode('UNAUTHORIZED');
        }

        $exists = Asset::query()
            ->where('organization_id', $actor->organization_id)
            ->where('asset_tag', $payload['asset_tag'])
            ->exists();

        if ($exists) {
            throw DomainException::fromCode('VALIDATION_FAILED', [
                'asset_tag' => ['ASSET_TAG_ALREADY_EXISTS'],
            ]);
        }

        return Asset::query()->create([
            'organization_id' => $actor->organization_id,
            'asset_tag' => $payload['asset_tag'],
            'name' => $payload['name'],
            'category' => $payload['category'],
            'status' => isset($payload['status']) ? AssetStatus::from($payload['status']) : AssetStatus::IN_STOCK,
            'serial_number' => $payload['serial_number'] ?? null,
            'purchase_date' => $payload['purchase_date'] ?? null,
            'warranty_until' => $payload['warranty_until'] ?? null,
        ]);
    }
}
