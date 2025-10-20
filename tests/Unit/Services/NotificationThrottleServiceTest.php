<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\NotificationThrottleService;
use Illuminate\Support\Facades\RateLimiter;

class NotificationThrottleServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('notification_throttle:team:1');
        RateLimiter::clear('notification_throttle:global');
    }

    public function test_attempt_send_succeeds_initially()
    {
        $sent = false;
        $result = NotificationThrottleService::attemptSend(1, function() use (&$sent) {
            $sent = true;
        });

        $this->assertTrue($result);
        $this->assertTrue($sent);
    }

    public function test_attempt_send_increments_counter()
    {
        $sent = false;
        NotificationThrottleService::attemptSend(1, function() use (&$sent) {
            $sent = true;
        });

        $this->assertTrue($sent);
        
        $quota = NotificationThrottleService::getRemainingQuota(1);
        $this->assertEquals(59, $quota['team']['remaining']);
        $this->assertEquals(199, $quota['global']['remaining']);
    }

    public function test_get_remaining_quota_returns_correct_structure()
    {
        $quota = NotificationThrottleService::getRemainingQuota(1);

        $this->assertArrayHasKey('team', $quota);
        $this->assertArrayHasKey('global', $quota);
        $this->assertArrayHasKey('remaining', $quota['team']);
        $this->assertArrayHasKey('limit', $quota['team']);
        $this->assertEquals(60, $quota['team']['limit']);
        $this->assertEquals(200, $quota['global']['limit']);
    }

    public function test_clear_limits_resets_counters()
    {
        NotificationThrottleService::attemptSend(1, function() {});
        NotificationThrottleService::attemptSend(1, function() {});

        NotificationThrottleService::clearLimits(1);

        $quota = NotificationThrottleService::getRemainingQuota(1);
        $this->assertEquals(60, $quota['team']['remaining']);
    }

    public function test_throttle_blocks_after_limit_reached()
    {
        for ($i = 0; $i < 60; $i++) {
            $result = NotificationThrottleService::attemptSend(1, function() {});
            $this->assertTrue($result);
        }

        $blocked = NotificationThrottleService::attemptSend(1, function() {
            $this->fail('Callback should not execute when throttled');
        });
        
        $this->assertFalse($blocked);

        $quota = NotificationThrottleService::getRemainingQuota(1);
        $this->assertEquals(0, $quota['team']['remaining']);
    }

    public function test_global_throttle_blocks_across_teams()
    {
        $callbackExecuted = 0;
        
        for ($teamId = 1; $teamId <= 4; $teamId++) {
            for ($i = 0; $i < 50; $i++) {
                $result = NotificationThrottleService::attemptSend($teamId, function() use (&$callbackExecuted) {
                    $callbackExecuted++;
                });
                if (!$result) {
                    break;
                }
            }
        }

        $this->assertEquals(200, $callbackExecuted, 'Exactly 200 messages should have been sent across teams');

        $blocked = NotificationThrottleService::attemptSend(5, function() use (&$callbackExecuted) {
            $callbackExecuted++;
        });
        
        $this->assertFalse($blocked, 'Team 5 should be blocked by global limit');
        $this->assertEquals(200, $callbackExecuted, 'No additional messages after global limit');

        $quota = NotificationThrottleService::getRemainingQuota(5);
        $this->assertEquals(0, $quota['global']['remaining'], 'Global quota should be exhausted');
    }
}
