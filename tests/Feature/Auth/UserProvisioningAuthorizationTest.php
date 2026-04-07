<?php

namespace Tests\Feature\Auth;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserProvisioningAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_create_user(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $technician = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $technician->assignRole('technician');

        $response = $this->actingAs($technician)->post(route('admin.users.store'), [
            'name' => 'Regular User',
            'email' => 'user@deskora.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
        ]);

        $response->assertForbidden();
    }

    public function test_guest_cannot_access_user_provisioning_endpoint(): void
    {
        $response = $this->post(route('admin.users.store'), [
            'name' => 'Regular User',
            'email' => 'user@deskora.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
        ]);

        $response->assertRedirect(route('login'));
    }
}
