<?php

namespace Tests\Feature\Frontend;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardExperienceTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_guest_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_root_redirects_authenticated_user_to_dashboard(): void
    {
        $organization = Organization::factory()->create();
        $user = User::factory()->create(['organization_id' => $organization->id]);

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_dashboard_renders_deskora_command_center_component(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $user = User::factory()->create(['organization_id' => $organization->id]);
        $user->assignRole('user');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('modules/dashboard/pages/DashboardPage', false)
                ->has('greeting.name')
                ->has('metrics.open_tickets')
                ->has('metrics.pending_approvals')
                ->has('metrics.active_sla')
                ->has('metrics.breached_sla')
                ->has('metrics.assigned_assets')
                ->has('quick_links', 1)
                ->has('recent_tickets')
                ->has('pending_approvals')
                ->has('recent_breaches')
            );
    }
}
