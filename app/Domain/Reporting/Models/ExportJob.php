<?php

namespace App\Domain\Reporting\Models;

use App\Domain\Shared\Enums\ExportJobStatus;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExportJob extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'requested_by',
        'export_type',
        'file_format',
        'filters_json',
        'fingerprint',
        'status',
        'file_disk',
        'file_path',
        'error_message',
        'attempt_count',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'requested_by' => 'integer',
            'filters_json' => 'array',
            'status' => ExportJobStatus::class,
            'attempt_count' => 'integer',
            'expires_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
