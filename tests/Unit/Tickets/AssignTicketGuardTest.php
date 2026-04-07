<?php

namespace Tests\Unit\Tickets;

use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Tickets\Actions\AssignTicket;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AssignTicketGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_assign_ticket_rejects_assignee_from_other_organization(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $orgA->id]);
        $admin->assignRole('admin');

        $requester = User::factory()->create(['organization_id' => $orgA->id]);
        $requester->assignRole('user');

        $crossOrgTechnician = User::factory()->create(['organization_id' => $orgB->id]);
        $crossOrgTechnician->assignRole('technician');

        $ticket = Ticket::query()->create([
            'organization_id' => $orgA->id,
            'requester_id' => $requester->id,
            'title' => 'Org-bound assignment',
            'description' => 'Assignee must be same org',
            'priority' => 'medium',
            'status' => TicketStatus::TRIAGED,
        ]);

        $this->expectException(AuthorizationException::class);

        $this->actingAs($admin);
        app(AssignTicket::class)($ticket, $crossOrgTechnician);
    }

    public function test_assign_ticket_rejects_non_technician_assignee(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $invalidAssignee = User::factory()->create(['organization_id' => $organization->id]);
        $invalidAssignee->assignRole('user');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Role-bound assignment',
            'description' => 'Assignee must be support role',
            'priority' => 'high',
            'status' => TicketStatus::TRIAGED,
        ]);

        $this->expectException(ValidationException::class);

        $this->actingAs($admin);
        app(AssignTicket::class)($ticket, $invalidAssignee);
    }
}
