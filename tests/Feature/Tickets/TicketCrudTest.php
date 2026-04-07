<?php

namespace Tests\Feature\Tickets;

use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_ticket(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $response = $this->actingAs($requester)->post(route('tickets.store'), [
            'title' => 'Laptop cannot connect VPN',
            'description' => 'VPN profile fails with timeout.',
            'priority' => 'high',
        ]);

        $response->assertRedirect();

        $ticket = Ticket::query()->where('title', 'Laptop cannot connect VPN')->firstOrFail();

        $this->assertSame($organization->id, $ticket->organization_id);
        $this->assertSame($requester->id, $ticket->requester_id);
        $this->assertSame(TicketStatus::NEW, $ticket->status);
        $this->assertDatabaseHas('ticket_activities', [
            'ticket_id' => $ticket->id,
            'activity_type' => 'created',
        ]);
    }

    public function test_assigned_technician_can_update_ticket_details(): void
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
            'title' => 'Monitor flickering',
            'description' => 'Display flickers every 10 minutes.',
            'priority' => 'medium',
            'status' => TicketStatus::IN_PROGRESS,
        ]);

        $response = $this->actingAs($technician)->put(route('tickets.update', $ticket), [
            'title' => 'Monitor flickering severe',
            'description' => 'Display flickers continuously.',
            'priority' => 'high',
        ]);

        $response->assertRedirect();
        $ticket->refresh();

        $this->assertSame('Monitor flickering severe', $ticket->title);
        $this->assertSame('high', $ticket->priority);
    }
}
