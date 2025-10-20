<?php

namespace App\Services;

use App\Models\Team;
use App\Models\User;

class TenantContext
{
    private static ?int $currentTeamId = null;
    private static ?User $currentUser = null;
    private static bool $isSuperAdmin = false;

    public static function setFromUser(User $user): void
    {
        self::$currentUser = $user;
        self::$currentTeamId = $user->current_team_id;
        self::$isSuperAdmin = $user->hasRole('super-admin');
    }

    public static function setTeamId(?int $teamId): void
    {
        self::$currentTeamId = $teamId;
    }

    public static function setAsSuperAdmin(bool $isSuperAdmin = true): void
    {
        self::$isSuperAdmin = $isSuperAdmin;
    }

    public static function getCurrentTeamId(): ?int
    {
        return self::$currentTeamId;
    }

    public static function getCurrentUser(): ?User
    {
        return self::$currentUser;
    }

    public static function isSuperAdmin(): bool
    {
        return self::$isSuperAdmin;
    }

    public static function hasContext(): bool
    {
        return self::$currentTeamId !== null;
    }

    public static function clear(): void
    {
        self::$currentTeamId = null;
        self::$currentUser = null;
        self::$isSuperAdmin = false;
    }

    public static function run(int $teamId, callable $callback, bool $isSuperAdmin = false)
    {
        $previousTeamId = self::$currentTeamId;
        $previousUser = self::$currentUser;
        $previousIsSuperAdmin = self::$isSuperAdmin;

        try {
            self::$currentTeamId = $teamId;
            self::$isSuperAdmin = $isSuperAdmin;
            
            return $callback();
        } finally {
            self::$currentTeamId = $previousTeamId;
            self::$currentUser = $previousUser;
            self::$isSuperAdmin = $previousIsSuperAdmin;
        }
    }

    public static function toArray(): array
    {
        return [
            'team_id' => self::$currentTeamId,
            'is_super_admin' => self::$isSuperAdmin,
        ];
    }

    public static function fromArray(array $context): void
    {
        self::$currentTeamId = $context['team_id'] ?? null;
        self::$isSuperAdmin = $context['is_super_admin'] ?? false;
    }
}
