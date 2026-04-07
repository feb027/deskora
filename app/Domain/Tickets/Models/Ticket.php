<?php

namespace App\Domain\Tickets\Models;

use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\SLA\Models\SlaTimeline;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket): void {
            if (blank($ticket->ticket_number)) {
                $ticket->ticket_number = self::generateTicketNumber();
            }
        });
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'ticket_number',
        'requester_id',
        'assignee_id',
        'ticket_type',
        'title',
        'description',
        'priority',
        'status',
        'opened_at',
        'triaged_at',
        'resolved_at',
        'closed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'requester_id' => 'integer',
            'assignee_id' => 'integer',
            'ticket_type' => 'string',
            'status' => TicketStatus::class,
            'opened_at' => 'datetime',
            'triaged_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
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
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return HasMany<TicketActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(TicketActivity::class);
    }

    /**
     * @return HasOne<SlaTimeline, $this>
     */
    public function latestSlaTimeline(): HasOne
    {
        return $this->hasOne(SlaTimeline::class)->latestOfMany();
    }

    private static function generateTicketNumber(): string
    {
        return sprintf('DSK-%s-%04d', now()->format('YmdHisv'), random_int(0, 9999));
    }
}
