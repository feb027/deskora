<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed baseline roles and permissions.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'users.create',
            'users.assign_role',
            'approvals.manage_policy',
            'approvals.decide',
            'sla.manage_policy',
        ];

        $permissionModels = [];

        foreach ($permissions as $permission) {
            $permissionModels[$permission] = Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate('admin', 'web')->syncPermissions(array_values($permissionModels));
        Role::findOrCreate('technician', 'web')->syncPermissions([
            $permissionModels['approvals.decide'],
        ]);
        Role::findOrCreate('user', 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
