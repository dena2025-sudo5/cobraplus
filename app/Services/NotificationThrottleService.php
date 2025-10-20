<?php

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;

class NotificationThrottleService
{
    private const TEAM_RATE_LIMIT = 60;
    private const GLOBAL_RATE_LIMIT = 200;
    private const WINDOW_MINUTES = 1;

    public static function attemptSend(int $teamId, callable $callback): bool
    {
        $teamKey = self::getTeamKey($teamId);
        $globalKey = self::getGlobalKey();

        if (RateLimiter::tooManyAttempts($teamKey, self::TEAM_RATE_LIMIT)) {
            Log::warning('NotificationThrottleService: Limite de taxa por team excedido', [
                'team_id' => $teamId,
                'limit' => self::TEAM_RATE_LIMIT,
                'window_minutes' => self::WINDOW_MINUTES,
                'current_attempts' => RateLimiter::attempts($teamKey)
            ]);
            return false;
        }

        if (RateLimiter::tooManyAttempts($globalKey, self::GLOBAL_RATE_LIMIT)) {
            Log::warning('NotificationThrottleService: Limite de taxa global excedido', [
                'team_id' => $teamId,
                'limit' => self::GLOBAL_RATE_LIMIT,
                'window_minutes' => self::WINDOW_MINUTES,
                'current_attempts' => RateLimiter::attempts($globalKey)
            ]);
            return false;
        }

        RateLimiter::hit($teamKey, self::WINDOW_MINUTES * 60);
        RateLimiter::hit($globalKey, self::WINDOW_MINUTES * 60);

        try {
            $callback();
            return true;
        } catch (\Exception $e) {
            Log::error('NotificationThrottleService: Erro ao executar callback', [
                'team_id' => $teamId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public static function getRemainingQuota(int $teamId): array
    {
        $teamKey = self::getTeamKey($teamId);
        $globalKey = self::getGlobalKey();

        $teamRemaining = self::TEAM_RATE_LIMIT - RateLimiter::attempts($teamKey);
        $globalRemaining = self::GLOBAL_RATE_LIMIT - RateLimiter::attempts($globalKey);

        return [
            'team' => [
                'remaining' => max(0, $teamRemaining),
                'limit' => self::TEAM_RATE_LIMIT
            ],
            'global' => [
                'remaining' => max(0, $globalRemaining),
                'limit' => self::GLOBAL_RATE_LIMIT
            ]
        ];
    }

    public static function clearLimits(int $teamId): void
    {
        $teamKey = self::getTeamKey($teamId);
        $globalKey = self::getGlobalKey();

        RateLimiter::clear($teamKey);
        RateLimiter::clear($globalKey);

        Log::info('NotificationThrottleService: Limites limpos', [
            'team_id' => $teamId
        ]);
    }

    private static function getTeamKey(int $teamId): string
    {
        return "notification_throttle:team:{$teamId}";
    }

    private static function getGlobalKey(): string
    {
        return "notification_throttle:global";
    }
}
