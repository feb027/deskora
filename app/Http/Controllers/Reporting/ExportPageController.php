<?php

namespace App\Http\Controllers\Reporting;

use App\Domain\Reporting\Models\ExportJob;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExportPageController extends Controller
{
    public function requestPage(Request $request): Response
    {
        $actor = $request->user();

        if (! $actor->hasAnyRole(['admin', 'technician'])) {
            abort(403);
        }

        return Inertia::render('modules/reporting/pages/ExportRequestPage', [
            'allowed_export_types' => $actor->hasRole('admin')
                ? ['tickets_summary', 'tickets_sla', 'assets_inventory']
                : ['tickets_summary', 'tickets_sla'],
            'allowed_formats' => ['xlsx', 'pdf'],
        ]);
    }

    public function historyPage(Request $request): Response
    {
        $actor = $request->user();

        if (! $actor->hasAnyRole(['admin', 'technician'])) {
            abort(403);
        }

        return Inertia::render('modules/reporting/pages/ExportHistoryPage', [
            'jobs' => $this->historyRows($actor),
        ]);
    }

    public function downloadPage(Request $request, ExportJob $exportJob): Response
    {
        $actor = $request->user();

        if ($actor->organization_id !== $exportJob->organization_id) {
            abort(403);
        }

        if (! $actor->hasRole('admin') && $actor->id !== $exportJob->requested_by) {
            abort(403);
        }

        return Inertia::render('modules/reporting/pages/ExportDownloadPage', [
            'job' => [
                'id' => $exportJob->id,
                'export_type' => $exportJob->export_type,
                'format' => $exportJob->file_format,
                'status' => $exportJob->status->value,
                'error_message' => $exportJob->error_message,
                'expires_at' => optional($exportJob->expires_at)->toIso8601String(),
            ],
        ]);
    }

    public function historyApi(Request $request): JsonResponse
    {
        $actor = $request->user();

        if (! $actor->hasAnyRole(['admin', 'technician'])) {
            abort(403);
        }

        return response()->json([
            'jobs' => $this->historyRows($actor),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function historyRows($actor): array
    {
        $query = ExportJob::query()
            ->where('organization_id', $actor->organization_id)
            ->latest('id');

        if (! $actor->hasRole('admin')) {
            $query->where('requested_by', $actor->id);
        }

        return $query
            ->limit(50)
            ->get()
            ->map(static fn (ExportJob $job): array => [
                'id' => $job->id,
                'export_type' => $job->export_type,
                'format' => $job->file_format,
                'status' => $job->status->value,
                'attempt_count' => $job->attempt_count,
                'error_message' => $job->error_message,
                'expires_at' => optional($job->expires_at)->toIso8601String(),
                'created_at' => optional($job->created_at)->toIso8601String(),
            ])
            ->values()
            ->all();
    }
}
