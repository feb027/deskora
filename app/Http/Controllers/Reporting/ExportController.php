<?php

namespace App\Http\Controllers\Reporting;

use App\Domain\Reporting\Actions\RequestExport;
use App\Domain\Reporting\Models\ExportJob;
use App\Domain\Shared\Enums\ExportJobStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class ExportController extends Controller
{
    public function store(Request $request, RequestExport $requestExport): JsonResponse
    {
        $validated = $request->validate([
            'export_type' => ['required', 'string'],
            'format' => ['required', 'string'],
            'filters' => ['nullable', 'array'],
        ]);

        $actor = $request->user();

        try {
            $result = $requestExport(
                actor: $actor,
                exportType: $validated['export_type'],
                filters: $validated['filters'] ?? [],
                format: $validated['format']
            );
        } catch (DomainException $exception) {
            return $this->domainErrorResponse($exception);
        }

        if (is_array($result) && array_key_exists('existing_job_id', $result)) {
            return response()->json($result, Response::HTTP_ACCEPTED);
        }

        return response()->json([
            'job' => $this->jobPayload($result),
        ], Response::HTTP_CREATED);
    }

    public function show(Request $request, ExportJob $exportJob): JsonResponse
    {
        try {
            $this->authorizeView($request->user(), $exportJob);
        } catch (AuthorizationException) {
            return response()->json(['code' => 'UNAUTHORIZED'], Response::HTTP_FORBIDDEN);
        }

        return response()->json([
            'job' => $this->jobPayload($exportJob),
        ]);
    }

    public function download(Request $request, ExportJob $exportJob)
    {
        try {
            $this->authorizeDownload($request->user(), $exportJob);
        } catch (AuthorizationException) {
            return response()->json(['code' => 'UNAUTHORIZED'], Response::HTTP_FORBIDDEN);
        }

        if (
            $exportJob->status !== ExportJobStatus::COMPLETED ||
            $exportJob->file_path === null
        ) {
            return response()->json(['code' => 'RESOURCE_NOT_FOUND'], Response::HTTP_NOT_FOUND);
        }

        if (! Storage::disk($exportJob->file_disk)->exists($exportJob->file_path)) {
            return response()->json(['code' => 'RESOURCE_NOT_FOUND'], Response::HTTP_NOT_FOUND);
        }

        return Storage::disk($exportJob->file_disk)->download(
            $exportJob->file_path,
            basename($exportJob->file_path)
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function jobPayload(ExportJob $job): array
    {
        return [
            'id' => $job->id,
            'export_type' => $job->export_type,
            'format' => $job->file_format,
            'status' => $job->status->value,
            'attempt_count' => $job->attempt_count,
            'error_message' => $job->error_message,
            'expires_at' => optional($job->expires_at)->toIso8601String(),
            'download_url' => $job->status === ExportJobStatus::COMPLETED
                ? URL::temporarySignedRoute(
                    'reports.exports.download',
                    now()->addMinutes(30),
                    ['exportJob' => $job->id]
                )
                : null,
        ];
    }

    private function authorizeView($actor, ExportJob $exportJob): void
    {
        if ($actor->organization_id !== $exportJob->organization_id) {
            throw new AuthorizationException('UNAUTHORIZED');
        }

        if (! $actor->hasRole('admin') && $actor->id !== $exportJob->requested_by) {
            throw new AuthorizationException('UNAUTHORIZED');
        }
    }

    private function authorizeDownload($actor, ExportJob $exportJob): void
    {
        $this->authorizeView($actor, $exportJob);
    }

    private function domainErrorResponse(DomainException $exception): JsonResponse
    {
        $status = match ($exception->domainCode) {
            'UNAUTHORIZED' => Response::HTTP_FORBIDDEN,
            'QUEUE_UNAVAILABLE' => Response::HTTP_SERVICE_UNAVAILABLE,
            'VALIDATION_FAILED' => Response::HTTP_UNPROCESSABLE_ENTITY,
            default => Response::HTTP_UNPROCESSABLE_ENTITY,
        };

        return response()->json([
            'code' => $exception->domainCode,
            'details' => $exception->details,
        ], $status);
    }
}
