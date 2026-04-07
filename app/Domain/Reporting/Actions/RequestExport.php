<?php

namespace App\Domain\Reporting\Actions;

use App\Domain\Reporting\Models\ExportJob;
use App\Domain\Reporting\Queries\NormalizeExportFilters;
use App\Domain\Shared\Enums\ExportJobStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Queue\Jobs\RunExportJob;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class RequestExport
{
    public function __construct(
        private readonly NormalizeExportFilters $normalizeExportFilters
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @param  null|callable(int): mixed  $dispatch
     * @return ExportJob|array{existing_job_id: int}
     */
    public function __invoke(
        User $actor,
        string $exportType,
        array $filters,
        string $format = 'xlsx',
        ?callable $dispatch = null
    ): ExportJob|array {
        if (! $actor->hasAnyRole(['admin', 'technician'])) {
            throw DomainException::fromCode('UNAUTHORIZED');
        }

        if ($exportType === 'assets_inventory' && ! $actor->hasRole('admin')) {
            throw DomainException::fromCode('UNAUTHORIZED');
        }

        if (! in_array($format, ['xlsx', 'pdf'], true)) {
            throw DomainException::fromCode('VALIDATION_FAILED', [
                'format' => ['UNSUPPORTED_FORMAT'],
            ]);
        }

        $normalizedFilters = ($this->normalizeExportFilters)($exportType, $filters);

        $fingerprint = sha1(json_encode([
            'export_type' => $exportType,
            'format' => $format,
            'filters' => $normalizedFilters,
        ], JSON_THROW_ON_ERROR));

        $dispatch ??= static fn (int $jobId) => RunExportJob::dispatch($jobId);

        try {
            $lockKey = sprintf('exports:%d:%s', $actor->id, $fingerprint);

            return Cache::lock($lockKey, 10)->block(5, function () use (
                $actor,
                $exportType,
                $format,
                $normalizedFilters,
                $fingerprint,
                $dispatch
            ): ExportJob|array {
                $existing = ExportJob::query()
                    ->where('requested_by', $actor->id)
                    ->whereIn('status', [ExportJobStatus::QUEUED, ExportJobStatus::PROCESSING])
                    ->where('fingerprint', $fingerprint)
                    ->where('created_at', '>=', now()->subSeconds(60))
                    ->first();

                if ($existing !== null) {
                    return ['existing_job_id' => $existing->id];
                }

                return DB::transaction(function () use ($actor, $exportType, $format, $normalizedFilters, $fingerprint, $dispatch): ExportJob {
                    $job = ExportJob::query()->create([
                        'organization_id' => $actor->organization_id,
                        'requested_by' => $actor->id,
                        'export_type' => $exportType,
                        'file_format' => $format,
                        'filters_json' => $normalizedFilters,
                        'fingerprint' => $fingerprint,
                        'status' => ExportJobStatus::QUEUED,
                        'file_disk' => 'local',
                        'attempt_count' => 0,
                    ]);

                    $dispatch($job->id);

                    return $job;
                });
            });
        } catch (LockTimeoutException) {
            throw DomainException::fromCode('QUEUE_UNAVAILABLE');
        } catch (DomainException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw DomainException::fromCode('QUEUE_UNAVAILABLE');
        }
    }
}
