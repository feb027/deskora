<?php

namespace Tests\Unit\Tickets;

use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Tickets\Actions\TransitionTicketStatus;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TransitionTicketStatusConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejects_stale_transition_when_ticket_was_already_transitioned(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Concurrency guard',
            'description' => 'Second stale transition must be rejected.',
            'priority' => 'high',
            'status' => TicketStatus::NEW,
        ]);

        $staleTicket = Ticket::query()->findOrFail($ticket->id);

        $this->actingAs($admin);

        $action = app(TransitionTicketStatus::class);

        $action($ticket, TicketStatus::TRIAGED, [
            'expected_status' => TicketStatus::NEW->value,
        ]);

        try {
            $action($staleTicket, TicketStatus::TRIAGED, [
                'expected_status' => TicketStatus::NEW->value,
            ]);

            $this->fail('Expected stale transition to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('expected_status', $exception->errors());
        }

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => TicketStatus::TRIAGED->value,
        ]);
        $this->assertDatabaseCount('ticket_activities', 1);
    }
}
