<?php

namespace Tests\Feature\Infrastructure;

use Tests\TestCase;

final class EnvironmentBootTest extends TestCase
{
    public function test_it_keeps_deterministic_postgres_and_redis_defaults_in_source_config(): void
    {
        $previousDb = getenv('DB_CONNECTION');
        $previousQueue = getenv('QUEUE_CONNECTION');
        $previousCache = getenv('CACHE_STORE');

        putenv('DB_CONNECTION');
        putenv('QUEUE_CONNECTION');
        putenv('CACHE_STORE');
        unset(
            $_ENV['DB_CONNECTION'],
            $_SERVER['DB_CONNECTION'],
            $_ENV['QUEUE_CONNECTION'],
            $_SERVER['QUEUE_CONNECTION'],
            $_ENV['CACHE_STORE'],
            $_SERVER['CACHE_STORE']
        );

        $databaseConfig = require config_path('database.php');
        $queueConfig = require config_path('queue.php');
        $cacheConfig = require config_path('cache.php');

        $this->assertSame('pgsql', $databaseConfig['default']);
        $this->assertSame('redis', $queueConfig['default']);
        $this->assertSame('redis', $cacheConfig['default']);

        if ($previousDb !== false) {
            putenv("DB_CONNECTION={$previousDb}");
        }
        if ($previousQueue !== false) {
            putenv("QUEUE_CONNECTION={$previousQueue}");
        }
        if ($previousCache !== false) {
            putenv("CACHE_STORE={$previousCache}");
        }
    }
}
