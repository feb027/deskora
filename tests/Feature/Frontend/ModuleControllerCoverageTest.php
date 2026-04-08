<?php

namespace Tests\Feature\Frontend;

use App\Domain\Approvals\Actions\StartApprovalFlow;
use App\Domain\Approvals\Models\ApprovalPolicy;
use App\Domain\Approvals\Models\ApprovalRequest;
use App\Domain\Assets\Models\Asset;
use App\Domain\Reporting\Models\ExportJob;
use App\Domain\SLA\Actions\CreateSlaPolicy;
use App\Domain\Shared\Enums\ExportJobStatus;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ModuleControllerCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_use_asset_pages_and_actions(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $technician = User::factory()->create(['organization_id' => $organization->id]);
        $technician->assignRole('technician');

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Docking station issue',
            'description' => 'Dock disconnects randomly.',
            'priority' => 'medium',
            'ticket_type' => 'incident',
            'status' => TicketStatus::NEW,
        ]);

        $createResponse = $this->actingAs($admin)->post(route('assets.store'), [
            'asset_tag' => 'AST-001',
            'name' => 'MacBook Pro 14',
            'category' => 'laptop',
            'serial_number' => 'SN-001',
        ]);

        $createResponse->assertRedirect();

        $asset = Asset::query()->where('asset_tag', 'AST-001')->firstOrFail();

        $this->actingAs($admin)->get(route('assets.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/assets/pages/AssetListPage', false));

        $this->actingAs($admin)->get(route('assets.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/assets/pages/AssetCreatePage', false));

        $this->actingAs($admin)->get(route('assets.show', $asset))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/assets/pages/AssetDetailPage', false));

        $this->actingAs($admin)->get(route('assets.assignment', $asset))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/assets/pages/AssetAssignmentPage', false));

        $this->actingAs($admin)->post(route('assets.assign-user', $asset), [
            'assigned_to_user_id' => $technician->id,
        ])->assertRedirect();

        $this->actingAs($admin)->patch(route('assets.status.update', $asset), [
            'status' => 'maintenance',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('assets.unassign', $asset))->assertRedirect();

        $this->actingAs($admin)->post(route('assets.assign-ticket', $asset), [
            'assigned_to_ticket_id' => $ticket->id,
        ])->assertRedirect();

        $this->actingAs($admin)->patch(route('assets.status.update', $asset), [
            'status' => 'in_stock',
        ])->assertSessionHasErrors(['asset']);

        $this->actingAs($admin)->post(route('assets.unassign', $asset))->assertRedirect();

        $this->actingAs($admin)->patch(route('assets.status.update', $asset), [
            'status' => 'in_stock',
        ])->assertRedirect();
    }

    public function test_bootstrap_sla_reporting_and_approval_controllers(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $technician = User::factory()->create(['organization_id' => $organization->id]);
        $technician->assignRole('technician');

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        ApprovalPolicy::query()->create([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'high',
            'requires_approval' => true,
            'l1_approver_user_id' => $technician->id,
            'l2_approver_user_id' => $admin->id,
            'is_active' => true,
        ]);

        app(CreateSlaPolicy::class)([
            'organization_id' => $organization->id,
            'ticket_type' => 'incident',
            'priority' => 'high',
            'first_response_minutes' => 10,
            'resolution_minutes' => 60,
        ]);

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'VPN cert renewal',
            'description' => 'Need urgent update.',
            'priority' => 'high',
            'ticket_type' => 'incident',
            'status' => TicketStatus::TRIAGED,
            'opened_at' => now(),
        ]);

        $approvalRequest = app(StartApprovalFlow::class)($ticket);

        $this->actingAs($admin)->get(route('api.session'))
            ->assertOk()
            ->assertJsonPath('user.email', $admin->email);

        $this->actingAs($admin)->get(route('api.lookups'))
            ->assertOk()
            ->assertJsonStructure(['ticket_priorities', 'ticket_types', 'ticket_statuses']);

        $this->actingAs($admin)->get(route('sla.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/sla/pages/SlaDashboardPage', false));

        $this->actingAs($admin)->get(route('sla.breaches'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/sla/pages/SlaBreachListPage', false));

        $this->actingAs($admin)->get(route('api.sla.metrics'))->assertOk();
        $this->actingAs($admin)->get(route('api.sla.breaches'))->assertOk();

        $this->actingAs($technician)->get(route('approvals.pending'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/approvals/pages/PendingApprovalsPage', false));

        $this->actingAs($admin)->get(route('approvals.show', $approvalRequest))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/approvals/pages/ApprovalDecisionPage', false));

        $this->actingAs($technician)->post(route('approvals.decisions.store', $approvalRequest), [
            'decision' => 'reject',
            'expected_version' => 1,
            'reason' => 'Need more evidence.',
        ])->assertRedirect();

        $this->assertDatabaseHas('approval_requests', [
            'id' => $approvalRequest->id,
            'state' => 'rejected',
        ]);

        $job = ExportJob::query()->create([
            'organization_id' => $organization->id,
            'requested_by' => $admin->id,
            'export_type' => 'tickets_summary',
            'file_format' => 'xlsx',
            'filters_json' => ['date_from' => now()->toDateString(), 'date_to' => now()->toDateString()],
            'fingerprint' => sha1('coverage-job'),
            'status' => ExportJobStatus::FAILED,
            'file_disk' => 'local',
            'attempt_count' => 1,
            'error_message' => 'no-file',
        ]);

        $this->actingAs($admin)->get(route('reports.exports.request-page'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/reporting/pages/ExportRequestPage', false));

        $this->actingAs($admin)->get(route('reports.exports.history-page'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/reporting/pages/ExportHistoryPage', false));

        $this->actingAs($admin)->get(route('reports.exports.download-page', $job))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('modules/reporting/pages/ExportDownloadPage', false));

        $this->actingAs($admin)->get(route('api.reports.exports.history'))
            ->assertOk()
            ->assertJsonCount(1, 'jobs');

        $this->actingAs($requester)->get(route('reports.exports.request-page'))->assertForbidden();
    }
}
