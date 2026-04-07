<?php

namespace App\Domain\Reporting\Actions;

use App\Domain\Reporting\Models\ExportJob;
use App\Domain\Shared\Enums\ExportJobStatus;
use Illuminate\Support\Facades\Storage;

class ExpireExportFile
{
    public function __invoke(ExportJob $exportJob): ExportJob
    {
        $job = ExportJob::query()->findOrFail($exportJob->id);

        if ($job->status !== ExportJobStatus::COMPLETED) {
            return $job;
        }

        if ($job->expires_at !== null && $job->expires_at->isFuture()) {
            return $job;
        }

        if ($job->file_path !== null && Storage::disk($job->file_disk)->exists($job->file_path)) {
            Storage::disk($job->file_disk)->delete($job->file_path);
        }

        $job->status = ExportJobStatus::EXPIRED;
        $job->file_path = null;
        $job->expires_at = null;
        $job->save();

        return $job;
    }
}
