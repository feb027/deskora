<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Shared\Enums\AssetStatus;
use App\Domain\Shared\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BootstrapController extends Controller
{
    public function session(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames()->values()->all(),
                'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
            ],
        ]);
    }

    public function lookups(): JsonResponse
    {
        return response()->json([
            'ticket_priorities' => ['low', 'medium', 'high', 'critical'],
            'ticket_types' => ['incident', 'service_request', 'access_request'],
            'ticket_statuses' => array_map(
                static fn (TicketStatus $status): string => $status->value,
                TicketStatus::cases()
            ),
            'asset_statuses' => array_map(
                static fn (AssetStatus $status): string => $status->value,
                AssetStatus::cases()
            ),
            'export_types' => ['tickets_summary', 'tickets_sla', 'assets_inventory'],
            'export_formats' => ['xlsx', 'pdf'],
        ]);
    }
}
