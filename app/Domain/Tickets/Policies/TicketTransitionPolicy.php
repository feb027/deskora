<?php

namespace App\Domain\Tickets\Policies;

use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Tickets\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

final class TicketTransitionPolicy
{
    /**
     * @var array<string, list<string>>
     */
    private const ALLOWED = [
        'new' => ['triaged'],
        'triaged' => ['in_progress'],
        'in_progress' => ['waiting_user', 'waiting_vendor', 'resolved'],
        'waiting_user' => ['in_progress'],
        'waiting_vendor' => ['in_progress'],
        'resolved' => ['closed'],
        'closed' => ['reopened'],
        'reopened' => ['triaged'],
        'rejected' => ['triaged'],
    ];

    /**
     * @var array<string, array{actor: string, requires: list<string>}>
     */
    private const TRANSITION_RULES = [
        'new->triaged' => ['actor' => 'admin', 'requires' => []],
        'triaged->in_progress' => [
            'actor' => 'admin|assigned_technician',
            'requires' => [],
        ],
        'waiting_user->in_progress' => [
            'actor' => 'admin|assigned_technician|requester',
            'requires' => ['requester_response'],
        ],
        'waiting_vendor->in_progress' => [
            'actor' => 'admin|assigned_technician',
            'requires' => ['vendor_update'],
        ],
        'in_progress->waiting_user' => [
            'actor' => 'admin|assigned_technician',
            'requires' => ['reason'],
        ],
        'in_progress->waiting_vendor' => [
            'actor' => 'admin|assigned_technician',
            'requires' => ['reason'],
        ],
        'in_progress->resolved' => [
            'actor' => 'admin|assigned_technician',
            'requires' => ['resolution_summary'],
        ],
        'resolved->closed' => [
            'actor' => 'admin|assigned_technician|requester',
            'requires' => [],
        ],
        'closed->reopened' => [
            'actor' => 'admin|requester',
            'requires' => ['reopen_reason'],
        ],
        'reopened->triaged' => [
            'actor' => 'admin',
            'requires' => [],
        ],
        'rejected->triaged' => [
            'actor' => 'admin|requester',
            'requires' => ['correction_note'],
        ],
    ];

    /**
     * @return list<TicketStatus>
     */
    public static function allowedTargets(TicketStatus $from): array
    {
        $targets = self::ALLOWED[$from->value] ?? [];

        return array_map(
            static fn (string $status): TicketStatus => TicketStatus::from($status),
            $targets
        );
    }

    /**
     * @return list<string>
     */
    public static function requiredFields(TicketStatus $from, TicketStatus $to): array
    {
        return self::TRANSITION_RULES[self::transitionKey($from, $to)]['requires'] ?? [];
    }

    /**
     * @param  array<string, mixed>  $context
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public static function assertCanTransition(
        User $actor,
        Ticket $ticket,
        TicketStatus $to,
        array $context = []
    ): void {
        $from = $ticket->status instanceof TicketStatus
            ? $ticket->status
            : TicketStatus::from((string) $ticket->status);

        $allowedTargets = array_map(
            static fn (TicketStatus $status): string => $status->value,
            self::allowedTargets($from)
        );

        if (! in_array($to->value, $allowedTargets, true)) {
            throw ValidationException::withMessages([
                'to_status' => ['TRANSITION_NOT_ALLOWED'],
            ]);
        }

        $rule = self::TRANSITION_RULES[self::transitionKey($from, $to)] ?? null;

        if ($rule !== null && ! self::actorMatches($rule['actor'], $actor, $ticket)) {
            throw new AuthorizationException('TRANSITION_FORBIDDEN');
        }

        foreach ($rule['requires'] ?? [] as $field) {
            $value = $context[$field] ?? null;
            if ($value === null || $value === '') {
                throw ValidationException::withMessages([
                    $field => ['TRANSITION_MISSING_PRECONDITION'],
                ]);
            }
        }
    }

    private static function transitionKey(TicketStatus $from, TicketStatus $to): string
    {
        return $from->value.'->'.$to->value;
    }

    private static function actorMatches(string $actorRule, User $actor, Ticket $ticket): bool
    {
        foreach (explode('|', $actorRule) as $actorToken) {
            if ($actorToken === 'admin' && $actor->hasRole('admin')) {
                return true;
            }

            if (
                $actorToken === 'assigned_technician'
                && $actor->hasRole('technician')
                && $ticket->assignee_id === $actor->id
            ) {
                return true;
            }

            if ($actorToken === 'requester' && $ticket->requester_id === $actor->id) {
                return true;
            }
        }

        return false;
    }
}
