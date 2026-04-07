<?php

namespace Tests\Feature\Assets;

use App\Domain\Assets\Actions\CreateAsset;
use App\Domain\Assets\Actions\LinkAssetToTicket;
use App\Domain\Assets\Actions\UnlinkAssetFromTicket;
use App\Domain\Assets\Models\AssetAssignment;
use App\Domain\Shared\Enums\AssetStatus;
use App\Domain\Shared\Enums\TicketStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Tickets\Models\Ticket;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetTicketLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_link_asset_to_ticket_and_unlink_it(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $technician = User::factory()->create(['organization_id' => $organization->id]);
        $technician->assignRole('technician');

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Need replacement charger',
            'description' => 'Charger lost during travel',
            'ticket_type' => 'request',
            'priority' => 'low',
            'status' => TicketStatus::IN_PROGRESS,
        ]);

        $asset = $this->actingAs($technician)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-004',
            'name' => 'USB-C Charger',
            'category' => 'accessory',
        ]);

        $linked = $this->actingAs($technician)->app->make(LinkAssetToTicket::class)($asset, $ticket);

        $asset->refresh();
        $this->assertSame($ticket->id, $linked->assigned_to_ticket_id);
        $this->assertSame(AssetStatus::IN_USE, $asset->status);

        $unlinked = $this->actingAs($technician)->app->make(UnlinkAssetFromTicket::class)($asset, $ticket);

        $asset->refresh();

        $this->assertSame($linked->id, $unlinked->id);
        $this->assertNotNull($unlinked->released_at);
        $this->assertSame(AssetStatus::IN_STOCK, $asset->status);
        $this->assertDatabaseCount('asset_assignments', 1);
    }

    public function test_link_asset_to_ticket_rejects_cross_org_access(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $otherOrganization = Organization::factory()->create();

        $technician = User::factory()->create(['organization_id' => $organization->id]);
        $technician->assignRole('technician');

        $requester = User::factory()->create(['organization_id' => $otherOrganization->id]);
        $requester->assignRole('user');

        $ticket = Ticket::query()->create([
            'organization_id' => $otherOrganization->id,
            'requester_id' => $requester->id,
            'title' => 'Mouse replacement',
            'description' => 'Mouse is broken',
            'ticket_type' => 'request',
            'priority' => 'medium',
            'status' => TicketStatus::IN_PROGRESS,
        ]);

        $asset = $this->actingAs($technician)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-005',
            'name' => 'Logitech Mouse',
            'category' => 'peripheral',
        ]);

        try {
            $this->actingAs($technician)->app->make(LinkAssetToTicket::class)($asset, $ticket);
            $this->fail('Expected unauthorized domain exception.');
        } catch (DomainException $exception) {
            $this->assertSame('UNAUTHORIZED', $exception->domainCode);
        }
    }

    public function test_unlink_requires_active_ticket_link_assignment(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $requester = User::factory()->create(['organization_id' => $organization->id]);
        $requester->assignRole('user');

        $ticket = Ticket::query()->create([
            'organization_id' => $organization->id,
            'requester_id' => $requester->id,
            'title' => 'Spare monitor needed',
            'description' => 'Need extra monitor for dashboard',
            'ticket_type' => 'request',
            'priority' => 'medium',
            'status' => TicketStatus::IN_PROGRESS,
        ]);

        $asset = $this->actingAs($admin)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-006',
            'name' => 'Dell 24 Monitor',
            'category' => 'monitor',
        ]);

        AssetAssignment::query()->create([
            'asset_id' => $asset->id,
            'assigned_to_user_id' => $requester->id,
            'assigned_at' => now(),
        ]);

        try {
            $this->actingAs($admin)->app->make(UnlinkAssetFromTicket::class)($asset, $ticket);
            $this->fail('Expected missing link exception.');
        } catch (DomainException $exception) {
            $this->assertSame('RESOURCE_NOT_FOUND', $exception->domainCode);
        }
    }
}
