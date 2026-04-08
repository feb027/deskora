<?php

namespace Tests\Feature\Tickets;

use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketLifecycleTransitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_TRANSITION_new_to_triaged_requires_admin_role(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $technician = User::factory()->create(['organization_id' => $organization->id]);
        $technician->assignRole('technician');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Cannot print',
            'description' => 'Printer queue stuck.',
            'priority' => 'low',
            'status' => TicketStatus::NEW,
        ]);

        $forbiddenResponse = $this->actingAs($technician)->post(route('tickets.transitions.store', $ticket), [
            'to_status' => TicketStatus::TRIAGED->value,
            'expected_status' => TicketStatus::NEW->value,
        ]);

        $forbiddenResponse->assertForbidden();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $allowedResponse = $this->actingAs($admin)->post(route('tickets.transitions.store', $ticket), [
            'to_status' => TicketStatus::TRIAGED->value,
            'expected_status' => TicketStatus::NEW->value,
        ]);

        $allowedResponse->assertRedirect();
        $ticket->refresh();

        $this->assertSame(TicketStatus::TRIAGED, $ticket->status);
    }

    public function test_TRANSITION_waiting_user_to_in_progress_requires_requester_response(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $technician = User::factory()->create(['organization_id' => $organization->id]);
        $technician->assignRole('technician');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'assignee_id' => $technician->id,
            'title' => 'Email issue',
            'description' => 'Cannot receive external email.',
            'priority' => 'high',
            'status' => TicketStatus::WAITING_USER,
        ]);

        $missingContextResponse = $this->actingAs($technician)->post(route('tickets.transitions.store', $ticket), [
            'to_status' => TicketStatus::IN_PROGRESS->value,
            'expected_status' => TicketStatus::WAITING_USER->value,
        ]);

        $missingContextResponse->assertRedirect();
        $missingContextResponse->assertSessionHasErrors(['requester_response']);

        $validResponse = $this->actingAs($requester)->post(route('tickets.transitions.store', $ticket), [
            'to_status' => TicketStatus::IN_PROGRESS->value,
            'expected_status' => TicketStatus::WAITING_USER->value,
            'requester_response' => 'User has shared the requested logs.',
        ]);

        $validResponse->assertRedirect();
        $ticket->refresh();

        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->status);
        $this->assertDatabaseHas('ticket_activities', [
            'ticket_id' => $ticket->id,
            'activity_type' => 'status_changed',
        ]);
    }
}
