<?php

namespace Tests\Unit\Jobs;

use Tests\TestCase;
use App\Jobs\DispatchNotificationBatch;
use App\Jobs\SendNotificationMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

class DispatchNotificationBatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_can_be_dispatched()
    {
        Queue::fake();

        DispatchNotificationBatch::dispatch(1);

        Queue::assertPushed(DispatchNotificationBatch::class, function ($job) {
            return $job->ruleId === 1;
        });
    }

    public function test_job_is_on_notifications_queue()
    {
        $job = new DispatchNotificationBatch(1);

        $this->assertEquals('notifications', $job->queue);
    }

    public function test_job_has_correct_retry_configuration()
    {
        $job = new DispatchNotificationBatch(1);

        $this->assertEquals(120, $job->timeout);
        $this->assertEquals(2, $job->tries);
    }
}
