<?php

namespace Tests\Feature\Reporting;

use App\Domain\Assets\Actions\CreateAsset;
use App\Domain\Reporting\Actions\FailExport;
use App\Domain\Reporting\Actions\RunExport;
use App\Domain\Reporting\Models\ExportJob;
use App\Domain\Reporting\Queries\BuildExportDatasetQuery;
use App\Domain\Shared\Enums\ExportJobStatus;
use App\Domain\Shared\Enums\SlaTimelineState;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\SLA\Models\SlaTimeline;
use App\Domain\Tickets\Models\Ticket;
use App\Infrastructure\Queue\Jobs\RunExportJob;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ReportingDatasetAndJobCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_build_dataset_query_applies_technician_scope_and_supports_all_export_types(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $technician = User::factory()->create(['organization_id' => $organization->id]);
        $technician->assignRole('technician');

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $ticketVisible = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'assignee_id' => $technician->id,
            'ticket_type' => 'incident',
            'title' => 'VPN Issue',
            'description' => 'Cannot connect',
            'priority' => 'high',
            'status' => TicketStatus::IN_PROGRESS,
            'opened_at' => now()->subDay(),
        ]);

        $ticketHidden = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'assignee_id' => $admin->id,
            'ticket_type' => 'incident',
            'title' => 'Printer Issue',
            'description' => 'Paper jam',
            'priority' => 'low',
            'status' => TicketStatus::TRIAGED,
            'opened_at' => now()->subDay(),
        ]);

        SlaTimeline::query()->create([
            'organization_id' => $organization->id,
            'ticket_id' => $ticketVisible->id,
            'started_at' => now()->subHour(),
            'last_resumed_at' => now()->subHour(),
            'first_response_due_at' => now()->subMinutes(45),
            'resolution_due_at' => now()->addHour(),
            'paused_total_seconds' => 0,
            'state' => SlaTimelineState::ACTIVE,
        ]);

        $asset = $this->actingAs($admin)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-COV-1',
            'name' => 'Coverage Laptop',
            'category' => 'device',
        ]);

        $summaryJob = ExportJob::query()->create([
            'organization_id' => $organization->id,
            'requested_by' => $technician->id,
            'export_type' => 'tickets_summary',
            'file_format' => 'xlsx',
            'filters_json' => [
                'date_from' => now()->subDays(2)->format('Y-m-d'),
                'date_to' => now()->format('Y-m-d'),
            ],
            'fingerprint' => 'summary-cov',
            'status' => ExportJobStatus::QUEUED,
            'file_disk' => 'local',
            'attempt_count' => 0,
        ]);

        $summaryRows = app(BuildExportDatasetQuery::class)($summaryJob);
        $this->assertCount(1, $summaryRows);
        $this->assertSame($ticketVisible->ticket_number, $summaryRows->first()['ticket_number']);

        $slaJob = ExportJob::query()->create([
            'organization_id' => $organization->id,
            'requested_by' => $admin->id,
            'export_type' => 'tickets_sla',
            'file_format' => 'xlsx',
            'filters_json' => [
                'date_from' => now()->subDays(2)->format('Y-m-d'),
                'date_to' => now()->format('Y-m-d'),
                'status' => [TicketStatus::IN_PROGRESS->value],
            ],
            'fingerprint' => 'sla-cov',
            'status' => ExportJobStatus::QUEUED,
            'file_disk' => 'local',
            'attempt_count' => 0,
        ]);
        $slaRows = app(BuildExportDatasetQuery::class)($slaJob);
        $this->assertCount(1, $slaRows);
        $this->assertSame($ticketVisible->ticket_number, $slaRows->first()['ticket_number']);

        $assetJob = ExportJob::query()->create([
            'organization_id' => $organization->id,
            'requested_by' => $admin->id,
            'export_type' => 'assets_inventory',
            'file_format' => 'xlsx',
            'filters_json' => [
                'asset_status' => ['in_stock'],
            ],
            'fingerprint' => 'asset-cov',
            'status' => ExportJobStatus::QUEUED,
            'file_disk' => 'local',
            'attempt_count' => 0,
        ]);
        $assetRows = app(BuildExportDatasetQuery::class)($assetJob);
        $this->assertCount(1, $assetRows);
        $this->assertSame($asset->asset_tag, $assetRows->first()['asset_tag']);

        $this->assertNotSame($ticketVisible->id, $ticketHidden->id);
    }

    public function test_run_export_supports_multiple_types_and_job_fail_path(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'ticket_type' => 'incident',
            'title' => 'Export Ticket',
            'description' => 'Sample',
            'priority' => 'high',
            'status' => TicketStatus::IN_PROGRESS,
            'opened_at' => now(),
        ]);

        $this->actingAs($admin)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-COV-2',
            'name' => 'Coverage Monitor',
            'category' => 'monitor',
        ]);

        $jobs = [
            ExportJob::query()->create([
                'organization_id' => $organization->id,
                'requested_by' => $admin->id,
                'export_type' => 'tickets_summary',
                'file_format' => 'xlsx',
                'filters_json' => [
                    'date_from' => now()->subDay()->format('Y-m-d'),
                    'date_to' => now()->addDay()->format('Y-m-d'),
                ],
                'fingerprint' => 'run-cov-1',
                'status' => ExportJobStatus::QUEUED,
                'file_disk' => 'local',
                'attempt_count' => 0,
            ]),
            ExportJob::query()->create([
                'organization_id' => $organization->id,
                'requested_by' => $admin->id,
                'export_type' => 'tickets_sla',
                'file_format' => 'xlsx',
                'filters_json' => [
                    'date_from' => now()->subDay()->format('Y-m-d'),
                    'date_to' => now()->addDay()->format('Y-m-d'),
                ],
                'fingerprint' => 'run-cov-2',
                'status' => ExportJobStatus::QUEUED,
                'file_disk' => 'local',
                'attempt_count' => 0,
            ]),
            ExportJob::query()->create([
                'organization_id' => $organization->id,
                'requested_by' => $admin->id,
                'export_type' => 'assets_inventory',
                'file_format' => 'pdf',
                'filters_json' => [],
                'fingerprint' => 'run-cov-3',
                'status' => ExportJobStatus::QUEUED,
                'file_disk' => 'local',
                'attempt_count' => 0,
            ]),
        ];

        foreach ($jobs as $job) {
            $completed = app(RunExport::class)($job);
            $this->assertSame(ExportJobStatus::COMPLETED, $completed->status);
            $this->assertNotNull($completed->file_path);
            Storage::disk('local')->assertExists($completed->file_path);
        }

        $failedJob = ExportJob::query()->create([
            'organization_id' => $organization->id,
            'requested_by' => $admin->id,
            'export_type' => 'tickets_summary',
            'file_format' => 'xlsx',
            'filters_json' => [],
            'fingerprint' => 'run-cov-4',
            'status' => ExportJobStatus::QUEUED,
            'file_disk' => 'local',
            'attempt_count' => 0,
        ]);

        (new RunExportJob($failedJob->id))->failed(new RuntimeException('forced failure'));

        $failedJob->refresh();
        $this->assertSame(ExportJobStatus::FAILED, $failedJob->status);

        $completed = $jobs[0]->fresh();
        app(FailExport::class)($completed, 'should-not-overwrite');
        $completed->refresh();
        $this->assertSame(ExportJobStatus::COMPLETED, $completed->status);
    }
}
