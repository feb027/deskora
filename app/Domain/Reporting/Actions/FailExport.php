<?php

namespace App\Domain\Reporting\Actions;

use App\Domain\Reporting\Models\ExportJob;
use App\Domain\Shared\Enums\ExportJobStatus;

class FailExport
{
    public function __invoke(ExportJob $exportJob, string $errorMessage): ExportJob
    {
        $job = ExportJob::query()->findOrFail($exportJob->id);

        if (
            $job->status === ExportJobStatus::COMPLETED ||
            $job->status === ExportJobStatus::EXPIRED
        ) {
            return $job;
        }

        $job->status = ExportJobStatus::FAILED;
        $job->error_message = str($errorMessage)->limit(500)->toString();
        $job->attempt_count += 1;
        $job->save();

        return $job;
    }
}
