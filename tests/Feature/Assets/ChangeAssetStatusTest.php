<?php

namespace Tests\Feature\Assets;

use App\Domain\Assets\Actions\AssignAsset;
use App\Domain\Assets\Actions\ChangeAssetStatus;
use App\Domain\Assets\Actions\CreateAsset;
use App\Domain\Shared\Enums\AssetStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChangeAssetStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_asset_status_to_maintenance(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $asset = $this->actingAs($admin)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-STATUS-1',
            'name' => 'Printer A',
            'category' => 'printer',
        ]);

        $changed = $this->actingAs($admin)->app->make(ChangeAssetStatus::class)($asset, AssetStatus::MAINTENANCE);

        $this->assertSame(AssetStatus::MAINTENANCE, $changed->status);
    }

    public function test_cannot_set_in_stock_while_asset_has_active_assignment(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $assignee = User::factory()->create(['organization_id' => $organization->id]);
        $assignee->assignRole('user');

        $asset = $this->actingAs($admin)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-STATUS-2',
            'name' => 'Switch A',
            'category' => 'network',
        ]);

        $this->actingAs($admin)->app->make(AssignAsset::class)($asset, $assignee);

        try {
            $this->actingAs($admin)->app->make(ChangeAssetStatus::class)($asset, AssetStatus::IN_STOCK);
            $this->fail('Expected validation failure when asset still assigned.');
        } catch (DomainException $exception) {
            $this->assertSame('VALIDATION_FAILED', $exception->domainCode);
        }
    }

    public function test_user_role_cannot_change_asset_status(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $organization = Organization::factory()->create();
        $admin = User::factory()->create(['organization_id' => $organization->id]);
        $admin->assignRole('admin');

        $user = User::factory()->create(['organization_id' => $organization->id]);
        $user->assignRole('user');

        $asset = $this->actingAs($admin)->app->make(CreateAsset::class)([
            'asset_tag' => 'AST-STATUS-3',
            'name' => 'Access Point',
            'category' => 'network',
        ]);

        try {
            $this->actingAs($user)->app->make(ChangeAssetStatus::class)($asset, AssetStatus::RETIRED);
            $this->fail('Expected unauthorized exception for user role.');
        } catch (DomainException $exception) {
            $this->assertSame('UNAUTHORIZED', $exception->domainCode);
        }
    }
}
