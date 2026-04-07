<?php

namespace App\Domain\Assets\Models;

use App\Domain\Shared\Enums\AssetStatus;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Asset extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'asset_tag',
        'name',
        'category',
        'status',
        'serial_number',
        'purchase_date',
        'warranty_until',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'status' => AssetStatus::class,
            'purchase_date' => 'date',
            'warranty_until' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return HasMany<AssetAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }

    /**
     * @return HasOne<AssetAssignment, $this>
     */
    public function activeAssignment(): HasOne
    {
        return $this->hasOne(AssetAssignment::class)->whereNull('released_at');
    }
}
