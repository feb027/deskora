<?php

namespace Tests\Unit\Reporting;

use App\Domain\Reporting\Actions\ExpireExportFile;
use App\Domain\Reporting\Models\ExportJob;
use App\Domain\Shared\Enums\ExportJobStatus;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExportRetentionContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_completed_export_is_marked_expired_and_file_deleted(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $job = ExportJob::query()->create([
            'organization_id' => $organization->id,
            'requested_by' => $admin->id,
            'export_type' => 'assets_inventory',
            'file_format' => 'xlsx',
            'filters_json' => [],
            'fingerprint' => 'expire-1',
            'status' => ExportJobStatus::COMPLETED,
            'file_disk' => 'local',
            'file_path' => 'exports/expire-1.xlsx',
            'attempt_count' => 1,
            'expires_at' => now()->subMinute(),
        ]);

        Storage::disk('local')->put('exports/expire-1.xlsx', 'dummy');

        app(ExpireExportFile::class)($job);

        $job->refresh();

        $this->assertSame(ExportJobStatus::EXPIRED, $job->status);
        $this->assertNull($job->file_path);
        Storage::disk('local')->assertMissing('exports/expire-1.xlsx');
    }

    public function test_failed_export_is_ignored_by_retention_action(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $job = ExportJob::query()->create([
            'organization_id' => $organization->id,
            'requested_by' => $admin->id,
            'export_type' => 'tickets_summary',
            'file_format' => 'xlsx',
            'filters_json' => [],
            'fingerprint' => 'expire-2',
            'status' => ExportJobStatus::FAILED,
            'file_disk' => 'local',
            'file_path' => null,
            'error_message' => 'boom',
            'attempt_count' => 3,
            'expires_at' => null,
        ]);

        app(ExpireExportFile::class)($job);

        $job->refresh();

        $this->assertSame(ExportJobStatus::FAILED, $job->status);
    }
}
