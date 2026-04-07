<?php

namespace Tests\Feature\Reporting;

use App\Domain\Reporting\Models\ExportJob;
use App\Domain\Shared\Enums\ExportJobStatus;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ExportAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_role_cannot_request_export(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $user = User::factory()->create(['organization_id' => $organization->id]);
        $user->assignRole('user');

        $response = $this->actingAs($user)->postJson(route('reports.exports.store'), [
            'export_type' => 'tickets_summary',
            'format' => 'xlsx',
            'filters' => [
                'date_from' => '2026-04-01',
                'date_to' => '2026-04-30',
            ],
        ]);

        $response->assertForbidden();
    }

    public function test_technician_cannot_request_assets_inventory_export(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $technician = User::factory()->create(['organization_id' => $organization->id]);
        $technician->assignRole('technician');

        $response = $this->actingAs($technician)->postJson(route('reports.exports.store'), [
            'export_type' => 'assets_inventory',
            'format' => 'xlsx',
            'filters' => [],
        ]);

        $response->assertForbidden();
    }

    public function test_download_requires_valid_signature_and_owner_or_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');

        $organization = Organization::factory()->create();

        $owner = User::factory()->create(['organization_id' => $organization->id]);
        $owner->assignRole('technician');

        $otherTechnician = User::factory()->create(['organization_id' => $organization->id]);
        $otherTechnician->assignRole('technician');

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $job = ExportJob::query()->create([
            'organization_id' => $organization->id,
            'requested_by' => $owner->id,
            'export_type' => 'tickets_summary',
            'file_format' => 'xlsx',
            'filters_json' => [
                'date_from' => '2026-04-01',
                'date_to' => '2026-04-30',
            ],
            'fingerprint' => 'abc123',
            'status' => ExportJobStatus::COMPLETED,
            'file_disk' => 'local',
            'file_path' => 'exports/test-file.xlsx',
            'attempt_count' => 1,
            'expires_at' => now()->addDays(7),
        ]);

        Storage::disk('local')->put('exports/test-file.xlsx', 'dummy-content');

        $signedUrl = URL::temporarySignedRoute(
            'reports.exports.download',
            now()->addMinutes(10),
            ['exportJob' => $job->id]
        );

        $this->actingAs($otherTechnician)
            ->get($signedUrl)
            ->assertForbidden();

        $this->actingAs($owner)
            ->get($signedUrl)
            ->assertOk();

        $this->actingAs($admin)
            ->get($signedUrl)
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('reports.exports.download', ['exportJob' => $job->id]))
            ->assertForbidden();
    }
}
