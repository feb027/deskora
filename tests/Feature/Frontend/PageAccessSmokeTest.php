<?php

namespace Tests\Feature\Frontend;

use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PageAccessSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_module_pages(): void
    {
        $organization = Organization::factory()->create();
        $requester = User::factory()->create(['organization_id' => $organization->id]);

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Unable to access intranet',
            'description' => 'Times out from office network.',
            'priority' => 'high',
            'ticket_type' => 'incident',
        ]);

        $routes = [
            route('tickets.index'),
            route('approvals.pending'),
            route('sla.dashboard'),
            route('assets.index'),
            route('reports.exports.request-page'),
            route('reports.exports.history-page'),
            route('tickets.show', $ticket),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_role_based_access_for_wave5_pages(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $technician = User::factory()->create(['organization_id' => $organization->id]);
        $technician->assignRole('technician');

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Laptop battery degraded',
            'description' => 'Drops from 100% to 20% quickly.',
            'priority' => 'medium',
            'ticket_type' => 'service_request',
        ]);

        $this->actingAs($admin)->get(route('tickets.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/tickets/pages/TicketListPage', false));

        $this->actingAs($admin)->get(route('approvals.pending'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/approvals/pages/PendingApprovalsPage', false));

        $this->actingAs($admin)->get(route('sla.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/sla/pages/SlaDashboardPage', false));

        $this->actingAs($admin)->get(route('assets.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/assets/pages/AssetListPage', false));

        $this->actingAs($admin)->get(route('reports.exports.history-page'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/reporting/pages/ExportHistoryPage', false));

        $this->actingAs($technician)->get(route('approvals.pending'))->assertOk();
        $this->actingAs($technician)->get(route('sla.dashboard'))->assertOk();
        $this->actingAs($technician)->get(route('assets.index'))->assertOk();
        $this->actingAs($technician)->get(route('reports.exports.request-page'))->assertOk();

        $this->actingAs($requester)->get(route('tickets.index'))->assertOk();
        $this->actingAs($requester)->get(route('tickets.show', $ticket))->assertOk();
        $this->actingAs($requester)->get(route('approvals.pending'))->assertForbidden();
        $this->actingAs($requester)->get(route('sla.dashboard'))->assertForbidden();
        $this->actingAs($requester)->get(route('assets.index'))->assertForbidden();
        $this->actingAs($requester)->get(route('reports.exports.request-page'))->assertForbidden();
    }
}
            route('assets.create'),
        $this->actingAs($admin)->get(route('assets.create'))->assertOk();
        $this->actingAs($technician)->get(route('assets.create'))->assertOk();
        $this->actingAs($requester)->get(route('assets.create'))->assertForbidden();
