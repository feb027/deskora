<?php

namespace Tests\Feature\Infrastructure;

use App\Infrastructure\Queue\Jobs\CleanupExpiredExportsJob;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SchedulerRegistrationTest extends TestCase
{
    public function test_cleanup_expired_exports_job_is_scheduled(): void
    {
        Artisan::call('schedule:list');
        $output = Artisan::output();

        $this->assertStringContainsString(CleanupExpiredExportsJob::class, $output);
    }
}
