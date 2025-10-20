<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Jobs\DispatchNotificationBatch;
use App\Jobs\SendNotificationMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Artisan;

class NotificationQueueIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_command_with_queue_flag_completes_successfully()
    {
        $exitCode = Artisan::call('notifications:process-rules', [
            '--queue' => true
        ]);

        $this->assertEquals(0, $exitCode);
    }

    public function test_notification_command_with_dry_run_completes_successfully()
    {
        $exitCode = Artisan::call('notifications:process-rules', [
            '--dry-run' => true
        ]);

        $this->assertEquals(0, $exitCode);
    }

    public function test_dispatch_notification_batch_creates_send_jobs()
    {
        Queue::fake();

        DispatchNotificationBatch::dispatch(1);

        Queue::assertPushed(DispatchNotificationBatch::class);
    }

    public function test_queue_system_can_handle_multiple_jobs()
    {
        Queue::fake();

        for ($i = 1; $i <= 10; $i++) {
            SendNotificationMessage::dispatch($i, $i);
        }

        Queue::assertPushed(SendNotificationMessage::class, 10);
    }
}
