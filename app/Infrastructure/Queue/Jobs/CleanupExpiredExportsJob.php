<?php

namespace App\Infrastructure\Queue\Jobs;

use App\Domain\Reporting\Actions\ExpireExportFile;
use App\Domain\Reporting\Models\ExportJob;
use App\Domain\Shared\Enums\ExportJobStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CleanupExpiredExportsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(): void
    {
        $expireExportFile = app(ExpireExportFile::class);

        ExportJob::query()
            ->where('status', ExportJobStatus::COMPLETED)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->chunkById(100, function ($jobs) use ($expireExportFile): void {
                foreach ($jobs as $job) {
                    $expireExportFile($job);
                }
            });
    }
}
