<?php

namespace App\Http\Controllers\Sla;

use App\Domain\SLA\Queries\GetSlaDashboardMetrics;
use App\Domain\SLA\Queries\ListSlaBreaches;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SlaController extends Controller
{
    public function dashboard(Request $request, GetSlaDashboardMetrics $getSlaDashboardMetrics, ListSlaBreaches $listSlaBreaches): Response
    {
        $actor = $request->user();

        if (! $actor->hasAnyRole(['admin', 'technician'])) {
            abort(403);
        }

        $metrics = $getSlaDashboardMetrics($actor->organization_id);
        $breaches = $listSlaBreaches($actor->organization_id)
            ->take(20)
            ->values()
            ->map(static fn ($timeline): array => [
                'id' => $timeline->id,
                'ticket_id' => $timeline->ticket_id,
                'state' => $timeline->state->value,
                'resolution_due_at' => optional($timeline->resolution_due_at)->toIso8601String(),
                'breached_resolution_at' => optional($timeline->breached_resolution_at)->toIso8601String(),
            ]);

        return Inertia::render('modules/sla/pages/SlaDashboardPage', [
            'metrics' => $metrics,
            'breaches' => $breaches,
        ]);
    }

    public function breaches(Request $request, ListSlaBreaches $listSlaBreaches): Response
    {
        $actor = $request->user();

        if (! $actor->hasAnyRole(['admin', 'technician'])) {
            abort(403);
        }

        $breaches = $listSlaBreaches($actor->organization_id)
            ->values()
            ->map(static fn ($timeline): array => [
                'id' => $timeline->id,
                'ticket_id' => $timeline->ticket_id,
                'state' => $timeline->state->value,
                'started_at' => optional($timeline->started_at)->toIso8601String(),
                'resolution_due_at' => optional($timeline->resolution_due_at)->toIso8601String(),
                'breached_resolution_at' => optional($timeline->breached_resolution_at)->toIso8601String(),
                'completed_at' => optional($timeline->completed_at)->toIso8601String(),
            ]);

        return Inertia::render('modules/sla/pages/SlaBreachListPage', [
            'breaches' => $breaches,
        ]);
    }

    public function metricsApi(Request $request, GetSlaDashboardMetrics $getSlaDashboardMetrics): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->hasAnyRole(['admin', 'technician'])) {
            abort(403);
        }

        return response()->json([
            'metrics' => $getSlaDashboardMetrics($actor->organization_id),
        ]);
    }

    public function breachesApi(Request $request, ListSlaBreaches $listSlaBreaches): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->hasAnyRole(['admin', 'technician'])) {
            abort(403);
        }

        $breaches = $listSlaBreaches($actor->organization_id)
            ->values()
            ->map(static fn ($timeline): array => [
                'id' => $timeline->id,
                'ticket_id' => $timeline->ticket_id,
                'state' => $timeline->state->value,
                'started_at' => optional($timeline->started_at)->toIso8601String(),
                'resolution_due_at' => optional($timeline->resolution_due_at)->toIso8601String(),
                'breached_resolution_at' => optional($timeline->breached_resolution_at)->toIso8601String(),
                'completed_at' => optional($timeline->completed_at)->toIso8601String(),
            ]);

        return response()->json([
            'breaches' => $breaches,
        ]);
    }
}
