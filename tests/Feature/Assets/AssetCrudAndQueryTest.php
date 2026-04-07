<?php

namespace Tests\Feature\Assets;

use App\Domain\Assets\Actions\AssignAsset;
use App\Domain\Assets\Actions\CreateAsset;
use App\Domain\Assets\Actions\UnassignAsset;
use App\Domain\Assets\Queries\GetAssetDetail;
use App\Domain\Assets\Queries\GetAssetHistory;
use App\Domain\Assets\Queries\ListAssets;
use App\Domain\Shared\Enums\AssetStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetCrudAndQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_asset_supports_same_tag_across_orgs_but_not_in_same_org(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();

        $adminA = User::factory()->create(['organization_id' => $orgA->id]);
        $adminA->assignRole('admin');

        $adminB = User::factory()->create(['organization_id' => $orgB->id]);
        $adminB->assignRole('admin');

        $this->actingAs($adminA)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-SHARED',
            'name' => 'Asset A',
            'category' => 'laptop',
        ]);

        $this->actingAs($adminB)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-SHARED',
            'name' => 'Asset B',
            'category' => 'laptop',
        ]);

        try {
            $this->actingAs($adminA)->app->make(CreateAsset::class)([
                'asset_tag' => 'AST-SHARED',
                'name' => 'Asset A duplicate',
                'category' => 'laptop',
            ]);
            $this->fail('Expected duplicate tag exception in same organization.');
        } catch (DomainException $exception) {
            $this->assertSame('VALIDATION_FAILED', $exception->domainCode);
        }
    }

    public function test_asset_queries_return_scoped_detail_list_and_history(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();

        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $assignee = User::factory()->create(['organization_id' => $organization->id]);
        $assignee->assignRole('user');

        $assetA = $this->actingAs($admin)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-007',
            'name' => 'iPad Mini',
            'category' => 'tablet',
        ]);

        $assetB = $this->actingAs($admin)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-008',
            'name' => 'HP Docking Station',
            'category' => 'accessory',
        ]);

        $this->actingAs($admin)->app->make(AssignAsset::class)($assetA, $assignee);
        $this->actingAs($admin)->app->make(UnassignAsset::class)($assetA);

        $listedInStock = app(ListAssets::class)($organization->id, [
            'status' => AssetStatus::IN_STOCK->value,
            'search' => 'HP',
        ]);

        $this->assertCount(1, $listedInStock);
        $this->assertSame($assetB->id, $listedInStock->first()->id);

        $detail = app(GetAssetDetail::class)($organization->id, $assetA->id);
        $this->assertNotNull($detail);
        $this->assertSame($assetA->id, $detail->id);
        $this->assertNull($detail->activeAssignment);

        $history = app(GetAssetHistory::class)($organization->id, $assetA->id);

        $this->assertCount(1, $history);
        $this->assertNotNull($history->first()->released_at);
    }
}
