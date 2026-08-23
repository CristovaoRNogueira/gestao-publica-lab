<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
use Illuminate\Console\Scheduling\Schedule;

class InfrastructureSmokeTest extends TestCase
{
    public function test_health_endpoint_returns_200()
    {
        $response = $this->get('/up');
        $response->assertStatus(200);
    }

    public function test_cache_is_functional()
    {
        Cache::put('smoke_test_key', 'it_works', 10);
        $this->assertEquals('it_works', Cache::get('smoke_test_key'));
    }

    public function test_session_is_functional()
    {
        Session::put('smoke_test_session', 'session_works');
        $this->assertEquals('session_works', Session::get('smoke_test_session'));
    }

    public function test_queue_connection_is_configured()
    {
        $connection = config('queue.default');
        $this->assertNotEmpty($connection);

        // Assert queue can receive a job in tests, Laravel fakes it or runs it synchronously depending on env,
        // but here we just check if it's reachable.
        Queue::pushRaw('smoke_test_payload', 'default');
        $this->assertTrue(true); // If no exception, connection is technically established/mocked.
    }

    public function test_scheduler_recognizes_tasks()
    {
        $schedule = app()->make(Schedule::class);
        $events = collect($schedule->events());

        // We check if our backup command is registered
        $hasBackupCommand = $events->contains(function ($event) {
            return str_contains($event->command, 'app:backup-db');
        });

        $this->assertTrue($hasBackupCommand, 'Scheduler does not have the app:backup-db command registered.');
    }

    public function test_filesystem_disk_is_functional()
    {
        $disk = config('filesystems.default');
        $this->assertNotEmpty($disk);

        Storage::disk($disk)->put('smoke_test.txt', 'test');
        $this->assertTrue(Storage::disk($disk)->exists('smoke_test.txt'));

        // Cleanup
        Storage::disk($disk)->delete('smoke_test.txt');
    }
}
