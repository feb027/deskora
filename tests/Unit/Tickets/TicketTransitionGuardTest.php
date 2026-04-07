<?php

namespace Tests\Unit\Tickets;

use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Tickets\Policies\TicketTransitionPolicy;
use PHPUnit\Framework\TestCase;

class TicketTransitionGuardTest extends TestCase
{
    public function test_transition_map_contains_expected_edges(): void
    {
        $targets = TicketTransitionPolicy::allowedTargets(TicketStatus::NEW);

        $this->assertSame([TicketStatus::TRIAGED], $targets);
    }

    public function test_transition_rule_requires_requester_response_for_waiting_user_to_in_progress(): void
    {
        $requirements = TicketTransitionPolicy::requiredFields(
            TicketStatus::WAITING_USER,
            TicketStatus::IN_PROGRESS
        );

        $this->assertSame(['requester_response'], $requirements);
    }

    public function test_transition_rule_requires_reason_for_in_progress_to_waiting_user(): void
    {
        $requirements = TicketTransitionPolicy::requiredFields(
            TicketStatus::IN_PROGRESS,
            TicketStatus::WAITING_USER
        );

        $this->assertSame(['reason'], $requirements);
    }
}
