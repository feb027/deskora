<?php

namespace App\Domain\Approvals\Models;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalPolicy extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'ticket_type',
        'priority',
        'requires_approval',
        'l1_approver_user_id',
        'l2_approver_user_id',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'requires_approval' => 'boolean',
            'l1_approver_user_id' => 'integer',
            'l2_approver_user_id' => 'integer',
            'is_active' => 'boolean',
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
    public function l1Approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'l1_approver_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function l2Approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'l2_approver_user_id');
    }
}
