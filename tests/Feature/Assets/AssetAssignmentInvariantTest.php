<?php

namespace Tests\Feature\Assets;

use App\Domain\Assets\Actions\AssignAsset;
use App\Domain\Assets\Actions\CreateAsset;
use App\Domain\Assets\Actions\UnassignAsset;
use App\Domain\Assets\Models\AssetAssignment;
use App\Domain\Shared\Enums\AssetStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetAssignmentInvariantTest extends TestCase
{
    use RefreshDatabase;

    public function test_asset_can_have_only_one_active_assignment(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $userOne = User::factory()->create(['organization_id' => $organization->id]);
        $userOne->assignRole('user');

        $userTwo = User::factory()->create(['organization_id' => $organization->id]);
        $userTwo->assignRole('user');

        $asset = $this->actingAs($admin)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-001',
            'name' => 'ThinkPad X1',
            'category' => 'laptop',
        ]);

        $assigned = $this->actingAs($admin)->app->make(AssignAsset::class)($asset, $userOne);
        $this->assertSame($userOne->id, $assigned->assigned_to_user_id);

        try {
            $this->actingAs($admin)->app->make(AssignAsset::class)($asset, $userTwo);
            $this->fail('Expected domain exception for duplicate active assignment.');
        } catch (DomainException $exception) {
            $this->assertSame('ASSET_ALREADY_ASSIGNED', $exception->domainCode);
        }

        $activeAssignments = AssetAssignment::query()
            ->where('asset_id', $asset->id)
            ->whereNull('released_at')
            ->count();

        $asset->refresh();

        $this->assertSame(1, $activeAssignments);
        $this->assertSame(AssetStatus::IN_USE, $asset->status);
    }

    public function test_assign_asset_rejects_inactive_or_cross_org_user(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $otherOrganization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $inactiveUser = User::factory()->create([
            'organization_id' => $organization->id,
            'is_active' => false,
        ]);
        $inactiveUser->assignRole('user');

        $crossOrgUser = User::factory()->create(['organization_id' => $otherOrganization->id]);
        $crossOrgUser->assignRole('user');

        $asset = $this->actingAs($admin)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-002',
            'name' => 'Dell Latitude',
            'category' => 'laptop',
        ]);

        try {
            $this->actingAs($admin)->app->make(AssignAsset::class)($asset, $inactiveUser);
            $this->fail('Expected exception for inactive user.');
        } catch (DomainException $exception) {
            $this->assertSame('ASSET_ASSIGNEE_INVALID', $exception->domainCode);
        }

        try {
            $this->actingAs($admin)->app->make(AssignAsset::class)($asset, $crossOrgUser);
            $this->fail('Expected exception for cross-org assignment.');
        } catch (DomainException $exception) {
            $this->assertSame('UNAUTHORIZED', $exception->domainCode);
        }
    }

    public function test_unassign_asset_releases_assignment_and_moves_back_to_stock(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $assignee = User::factory()->create(['organization_id' => $organization->id]);
        $assignee->assignRole('user');

        $asset = $this->actingAs($admin)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-003',
            'name' => 'MacBook Air',
            'category' => 'laptop',
        ]);

        $assignment = $this->actingAs($admin)->app->make(AssignAsset::class)($asset, $assignee);
        $released = $this->actingAs($admin)->app->make(UnassignAsset::class)($asset);

        $asset->refresh();

        $this->assertSame($assignment->id, $released->id);
        $this->assertNotNull($released->released_at);
        $this->assertSame(AssetStatus::IN_STOCK, $asset->status);
    }
}
