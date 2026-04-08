<?php

namespace App\Http\Controllers\Assets;

use App\Domain\Assets\Actions\AssignAsset;
use App\Domain\Assets\Actions\ChangeAssetStatus;
use App\Domain\Assets\Actions\CreateAsset;
use App\Domain\Assets\Actions\LinkAssetToTicket;
use App\Domain\Assets\Actions\UnassignAsset;
use App\Domain\Assets\Models\Asset;
use App\Domain\Assets\Queries\GetAssetDetail;
use App\Domain\Assets\Queries\GetAssetHistory;
use App\Domain\Assets\Queries\ListAssets;
use App\Domain\Shared\Enums\AssetStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Tickets\Models\Ticket;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssetController extends Controller
{
    public function index(Request $request, ListAssets $listAssets): Response
    {
        $actor = $request->user();
        $this->authorizeAssetAccess($actor);

        $assets = $listAssets($actor->organization_id, [
            'status' => $request->query('status'),
            'category' => $request->query('category'),
            'search' => $request->query('search'),
        ])->map(fn (Asset $asset): array => $this->serializeAsset($asset))->values();

        return Inertia::render('modules/assets/pages/AssetListPage', [
            'assets' => $assets,
            'filters' => [
                'status' => $request->query('status'),
                'category' => $request->query('category'),
                'search' => $request->query('search'),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorizeAssetAccess($request->user());

        return Inertia::render('modules/assets/pages/AssetCreatePage');
    }

    public function show(Request $request, Asset $asset, GetAssetDetail $getAssetDetail, GetAssetHistory $getAssetHistory): Response
    {
        $actor = $request->user();
        $this->authorizeAssetAccess($actor);

        $detail = $getAssetDetail($actor->organization_id, $asset->id);

        if ($detail === null) {
            abort(404);
        }

        return Inertia::render('modules/assets/pages/AssetDetailPage', [
            'asset' => $this->serializeAsset($detail),
            'history' => $getAssetHistory($actor->organization_id, $asset->id)
                ->map(static fn ($assignment): array => [
                    'id' => $assignment->id,
                    'assigned_to_user' => $assignment->assignedUser?->only(['id', 'name', 'email']),
                    'assigned_to_ticket' => $assignment->assignedTicket?->only(['id', 'ticket_number', 'title', 'status']),
                    'assigned_at' => optional($assignment->assigned_at)->toIso8601String(),
                    'released_at' => optional($assignment->released_at)->toIso8601String(),
                ])
                ->values(),
        ]);
    }

    public function assignment(Request $request, Asset $asset, GetAssetDetail $getAssetDetail, GetAssetHistory $getAssetHistory): Response
    {
        $actor = $request->user();
        $this->authorizeAssetAccess($actor);

        $detail = $getAssetDetail($actor->organization_id, $asset->id);

        if ($detail === null) {
            abort(404);
        }

        return Inertia::render('modules/assets/pages/AssetAssignmentPage', [
            'asset' => $this->serializeAsset($detail),
            'history' => $getAssetHistory($actor->organization_id, $asset->id)
                ->map(static fn ($assignment): array => [
                    'id' => $assignment->id,
                    'assigned_to_user' => $assignment->assignedUser?->only(['id', 'name', 'email']),
                    'assigned_to_ticket' => $assignment->assignedTicket?->only(['id', 'ticket_number', 'title', 'status']),
                    'assigned_at' => optional($assignment->assigned_at)->toIso8601String(),
                    'released_at' => optional($assignment->released_at)->toIso8601String(),
                ])
                ->values(),
        ]);
    }

    public function store(Request $request, CreateAsset $createAsset): RedirectResponse
    {
        $validated = $request->validate([
            'asset_tag' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:64'],
            'status' => ['nullable', 'string', 'in:in_stock,in_use,maintenance,retired'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'purchase_date' => ['nullable', 'date'],
            'warranty_until' => ['nullable', 'date'],
        ]);

        try {
            $asset = $createAsset($validated);
        } catch (DomainException $exception) {
            return back()->withErrors(['asset' => $exception->domainCode]);
        }

        return redirect()->route('assets.show', $asset)->with('status', 'asset-created');
    }

    public function assignUser(Request $request, Asset $asset, AssignAsset $assignAsset): RedirectResponse
    {
        $validated = $request->validate([
            'assigned_to_user_id' => ['required', 'integer'],
        ]);

        $assignee = User::query()->findOrFail((int) $validated['assigned_to_user_id']);

        try {
            $assignAsset($asset, $assignee);
        } catch (DomainException $exception) {
            return back()->withErrors(['asset' => $exception->domainCode]);
        }

        return back()->with('status', 'asset-assigned-user');
    }

    public function assignTicket(Request $request, Asset $asset, LinkAssetToTicket $linkAssetToTicket): RedirectResponse
    {
        $validated = $request->validate([
            'assigned_to_ticket_id' => ['required', 'integer'],
        ]);

        $ticket = Ticket::query()->findOrFail((int) $validated['assigned_to_ticket_id']);

        try {
            $linkAssetToTicket($asset, $ticket);
        } catch (DomainException $exception) {
            return back()->withErrors(['asset' => $exception->domainCode]);
        }

        return back()->with('status', 'asset-assigned-ticket');
    }

    public function unassign(Asset $asset, UnassignAsset $unassignAsset): RedirectResponse
    {
        try {
            $unassignAsset($asset);
        } catch (DomainException $exception) {
            return back()->withErrors(['asset' => $exception->domainCode]);
        }

        return back()->with('status', 'asset-unassigned');
    }

    public function updateStatus(Request $request, Asset $asset, ChangeAssetStatus $changeAssetStatus): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:in_stock,in_use,maintenance,retired'],
        ]);

        try {
            $changeAssetStatus($asset, AssetStatus::from($validated['status']));
        } catch (DomainException $exception) {
            return back()->withErrors(['asset' => $exception->domainCode]);
        }

        return back()->with('status', 'asset-status-updated');
    }

    private function authorizeAssetAccess($actor): void
    {
        if (! $actor->hasAnyRole(['admin', 'technician'])) {
            abort(403);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeAsset(Asset $asset): array
    {
        return [
            'id' => $asset->id,
            'asset_tag' => $asset->asset_tag,
            'name' => $asset->name,
            'category' => $asset->category,
            'status' => $asset->status->value,
            'serial_number' => $asset->serial_number,
            'purchase_date' => optional($asset->purchase_date)->toDateString(),
            'warranty_until' => optional($asset->warranty_until)->toDateString(),
            'active_assignment' => $asset->activeAssignment ? [
                'id' => $asset->activeAssignment->id,
                'assigned_to_user' => $asset->activeAssignment->assignedUser?->only(['id', 'name', 'email']),
                'assigned_to_ticket' => $asset->activeAssignment->assignedTicket?->only(['id', 'ticket_number', 'title', 'status']),
                'assigned_at' => optional($asset->activeAssignment->assigned_at)->toIso8601String(),
            ] : null,
            'created_at' => optional($asset->created_at)->toIso8601String(),
            'updated_at' => optional($asset->updated_at)->toIso8601String(),
        ];
    }
}
