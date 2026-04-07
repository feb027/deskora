<?php

namespace Tests\Feature\Reporting;

use App\Domain\Reporting\Actions\RequestExport;
use App\Domain\Reporting\Actions\RunExport;
use App\Domain\Shared\Enums\ExportJobStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Queue\Jobs\CleanupExpiredExportsJob;
use App\Infrastructure\Queue\Jobs\RunExportJob;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExportLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_request_is_idempotent_within_60_seconds_and_dispatches_job(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        Bus::fake();

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $payload = [
            'export_type' => 'tickets_summary',
            'format' => 'xlsx',
            'filters' => [
                'date_from' => '2026-04-01',
                'date_to' => '2026-04-30',
                'status' => ['in_progress', 'resolved'],
            ],
        ];

        $first = $this->actingAs($admin)->postJson(route('reports.exports.store'), $payload);

        $first->assertCreated();

        $firstJobId = $first->json('job.id');
        $this->assertNotNull($firstJobId);

        Bus::assertDispatched(RunExportJob::class);
        $this->assertDatabaseCount('export_jobs', 1);

        $second = $this->actingAs($admin)->postJson(route('reports.exports.store'), $payload);

        $second->assertStatus(202);
        $second->assertJsonPath('existing_job_id', $firstJobId);
        $this->assertDatabaseCount('export_jobs', 1);
    }

    public function test_queue_unavailable_returns_503_and_does_not_create_row(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        try {
            $this->actingAs($admin)->app->make(RequestExport::class)(
                actor: $admin,
                exportType: 'tickets_summary',
                filters: [
                    'date_from' => '2026-04-01',
                    'date_to' => '2026-04-30',
                ],
                format: 'xlsx',
                dispatch: static function (): void {
                    throw new \RuntimeException('queue-down');
                }
            );

            $this->fail('Expected queue unavailable domain exception.');
        } catch (DomainException $exception) {
            $this->assertSame('QUEUE_UNAVAILABLE', $exception->domainCode);
        }

        $this->assertDatabaseCount('export_jobs', 0);
    }

    public function test_run_export_and_cleanup_job_follow_retention_contract(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $exportJob = $this->actingAs($admin)->app->make(RequestExport::class)(
            actor: $admin,
            exportType: 'assets_inventory',
            filters: [
                'asset_status' => ['in_stock'],
            ],
            format: 'xlsx',
            dispatch: static function (): void {
                // no-op for deterministic test
            }
        );

        $completed = app(RunExport::class)($exportJob);

        $this->assertSame(ExportJobStatus::COMPLETED, $completed->status);
        $this->assertNotNull($completed->file_path);
        $this->assertNotNull($completed->expires_at);
        Storage::disk($completed->file_disk)->assertExists($completed->file_path);

        $completed->expires_at = now()->subDay();
        $completed->save();

        app(CleanupExpiredExportsJob::class)->handle();

        $completed->refresh();

        $this->assertSame(ExportJobStatus::EXPIRED, $completed->status);
        $this->assertNull($completed->file_path);
    }
}
