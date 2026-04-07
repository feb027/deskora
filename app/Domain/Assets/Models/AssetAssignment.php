<?php

namespace App\Domain\Assets\Models;

use App\Domain\Tickets\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetAssignment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'asset_id',
        'assigned_to_user_id',
        'assigned_to_ticket_id',
        'assigned_at',
        'released_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'asset_id' => 'integer',
            'assigned_to_user_id' => 'integer',
            'assigned_to_ticket_id' => 'integer',
            'assigned_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function assignedTicket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'assigned_to_ticket_id');
    }
}
