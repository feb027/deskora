<?php

namespace App\Domain\SLA\Models;

use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaTimeline extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'organization_id',
        'ticket_id',
        'started_at',
        'last_resumed_at',
        'paused_at',
        'first_response_due_at',
        'resolution_due_at',
        'paused_total_seconds',
        'state',
        'completed_at',
        'breached_first_response_at',
        'breached_resolution_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'ticket_id' => 'integer',
            'started_at' => 'datetime',
            'last_resumed_at' => 'datetime',
            'paused_at' => 'datetime',
            'first_response_due_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'paused_total_seconds' => 'integer',
            'state' => SlaTimelineState::class,
            'completed_at' => 'datetime',
            'breached_first_response_at' => 'datetime',
            'breached_resolution_at' => 'datetime',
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
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
