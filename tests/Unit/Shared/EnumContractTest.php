<?php

namespace Tests\Unit\Shared;

use App\Domain\Shared\Enums\ApprovalState;
use App\Domain\Shared\Enums\AssetStatus;
use App\Domain\Shared\Enums\ExportJobStatus;
use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Shared\Errors\DomainError;
use PHPUnit\Framework\TestCase;

final class EnumContractTest extends TestCase
{
    public function test_ticket_status_values_are_canonical(): void
    {
        $this->assertSame(
            ['new', 'triaged', 'approval_l1', 'approval_l2', 'in_progress', 'waiting_user', 'waiting_vendor', 'resolved', 'closed', 'rejected', 'reopened'],
            array_map(static fn ($case) => $case->value, TicketStatus::cases())
        );
    }

    public function test_non_ticket_enums_are_canonical(): void
    {
        $this->assertSame(['pending_l1', 'pending_l2', 'approved', 'rejected', 'cancelled'], array_map(static fn ($case) => $case->value, ApprovalState::cases()));
        $this->assertSame(['active', 'paused', 'completed', 'breached'], array_map(static fn ($case) => $case->value, SlaTimelineState::cases()));
        $this->assertSame(['in_stock', 'in_use', 'maintenance', 'retired'], array_map(static fn ($case) => $case->value, AssetStatus::cases()));
        $this->assertSame(['queued', 'processing', 'completed', 'failed', 'expired'], array_map(static fn ($case) => $case->value, ExportJobStatus::cases()));
    }

    public function test_domain_error_contract_fields(): void
    {
        $error = new DomainError('VALIDATION_FAILED', 'invalid payload', ['field' => 'title']);

        $this->assertSame('VALIDATION_FAILED', $error->code);
        $this->assertSame('invalid payload', $error->message);
        $this->assertSame(['field' => 'title'], $error->details);
    }
}
