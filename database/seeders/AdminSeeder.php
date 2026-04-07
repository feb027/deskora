<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Seed one default admin user for local setup.
     */
    public function run(): void
    {
        $organization = Organization::firstOrCreate(
            ['name' => 'Deskora Local Organization'],
            [
                'timezone' => 'Asia/Bangkok',
                'is_active' => true,
            ]
        );

        $admin = User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@deskora.local')],
            [
                'name' => env('ADMIN_NAME', 'Deskora Admin'),
                'password' => env('ADMIN_PASSWORD', 'password'),
                'organization_id' => $organization->id,
                'is_active' => true,
            ]
        );

        $admin->syncRoles(['admin']);
    }
}
