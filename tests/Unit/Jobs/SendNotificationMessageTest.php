<?php

namespace Tests\Unit\Jobs;

use Tests\TestCase;
use App\Jobs\SendNotificationMessage;
use App\Models\NotificationRule;
use App\Models\FinancialTransaction;
use App\Models\Team;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

class SendNotificationMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_can_be_dispatched()
    {
        Queue::fake();

        SendNotificationMessage::dispatch(1, 1);

        Queue::assertPushed(SendNotificationMessage::class, function ($job) {
            return $job->ruleId === 1 && $job->transactionId === 1;
        });
    }

    public function test_job_is_on_notifications_queue()
    {
        $job = new SendNotificationMessage(1, 1);

        $this->assertEquals('notifications', $job->queue);
    }

    public function test_job_has_correct_retry_configuration()
    {
        $job = new SendNotificationMessage(1, 1);

        $this->assertEquals(60, $job->timeout);
        $this->assertEquals(3, $job->tries);
        $this->assertEquals([30, 60, 120], $job->backoff);
    }
}
