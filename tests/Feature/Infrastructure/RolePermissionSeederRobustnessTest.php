<?php

namespace Tests\Feature\Infrastructure;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionSeederRobustnessTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_permission_seeder_works_even_when_model_events_are_disabled(): void
    {
        Model::withoutEvents(function (): void {
            $this->seed(RolePermissionSeeder::class);
        });

        $admin = Role::query()->where('name', 'admin')->where('guard_name', 'web')->firstOrFail();
        $technician = Role::query()->where('name', 'technician')->where('guard_name', 'web')->firstOrFail();

        $this->assertTrue($admin->hasPermissionTo('users.create'));
        $this->assertTrue($admin->hasPermissionTo('users.assign_role'));
        $this->assertTrue($technician->hasPermissionTo('approvals.decide'));
    }
}
