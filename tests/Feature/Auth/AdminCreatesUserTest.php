<?php

namespace Tests\Feature\Auth;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCreatesUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_user_with_role_in_same_organization(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $admin = User::factory()->create([
            'organization_id' => $organization->id,
        ]);
        $admin->assignRole('admin');

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Deskora Technician',
            'email' => 'tech@deskora.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'technician',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('users', [
            'organization_id' => $organization->id,
            'email' => 'tech@deskora.test',
            'is_active' => true,
        ]);

        $createdUser = User::where('email', 'tech@deskora.test')->firstOrFail();
        $this->assertTrue($createdUser->hasRole('technician'));
    }
}
