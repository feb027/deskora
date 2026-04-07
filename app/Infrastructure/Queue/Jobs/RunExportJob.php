<?php

namespace App\Infrastructure\Queue\Jobs;

use App\Domain\Reporting\Actions\FailExport;
use App\Domain\Reporting\Actions\RunExport;
use App\Domain\Reporting\Models\ExportJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class RunExportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly int $exportJobId
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [5, 15, 45];
    }

    /**
     * @return list<string>
     */
    public function tags(): array
    {
        return ['export:'.$this->exportJobId];
    }

    public function handle(RunExport $runExport): void
    {
        $job = ExportJob::query()->find($this->exportJobId);

        if ($job === null) {
            return;
        }

        $runExport($job);
    }

    public function failed(Throwable $exception): void
    {
        $job = ExportJob::query()->find($this->exportJobId);

        if ($job === null) {
            return;
        }

        app(FailExport::class)($job, $exception->getMessage());
    }
}
