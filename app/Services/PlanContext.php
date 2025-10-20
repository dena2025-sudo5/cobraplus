<?php

namespace App\Services;

use App\Models\Team;
use App\Models\SubscriptionPlan;
use App\Models\PlanUsageMonthly;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PlanContext
{
    private const CACHE_TTL = 600;

    public function getCurrentPlan(Team $team): ?SubscriptionPlan
    {
        $cacheKey = "team.{$team->id}.current_plan";
        
        $subscription = $team->teamSubscription;
        
        if (!$subscription || !$subscription->isActive()) {
            Cache::forget($cacheKey);
            return null;
        }
        
        $cacheTtl = self::CACHE_TTL;
        if ($subscription->ends_at) {
            $secondsUntilExpiry = now()->diffInSeconds($subscription->ends_at, false);
            if ($secondsUntilExpiry > 0 && $secondsUntilExpiry < $cacheTtl) {
                $cacheTtl = max(60, $secondsUntilExpiry);
            }
        }
        
        return Cache::remember($cacheKey, $cacheTtl, function () use ($subscription) {
            return $subscription->plan;
        });
    }

    public function getUsage(Team $team): array
    {
        $usage = PlanUsageMonthly::getCurrentMonthUsage($team->id);
        
        return [
            'whatsapp_messages_sent' => $usage->whatsapp_messages_sent,
            'transactions_count' => $usage->transactions_count,
        ];
    }

    public function canPerformAction(Team $team, string $resource): bool
    {
        // Super admins têm acesso ilimitado - verificar ANTES de checar plano
        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->hasRole('super-admin', $team)) {
            Log::info('PlanContext::canPerformAction: Super admin bypass ativado', [
                'team_id' => $team->id,
                'feature' => $resource,
                'user_id' => \Illuminate\Support\Facades\Auth::id()
            ]);
            
            return true;
        }
        
        $plan = $this->getCurrentPlan($team);
        
        if (!$plan) {
            return false;
        }
        
        switch ($resource) {
            case 'users':
                $limit = $plan->max_users;
                if ($limit === null) {
                    return true;
                }
                $currentCount = $team->users()->count();
                return $currentCount < $limit;
                
            case 'customers':
                $limit = $plan->max_customers;
                if ($limit === null) {
                    return true;
                }
                $currentCount = $team->customers()->count();
                return $currentCount < $limit;
                
            case 'products':
                $limit = $plan->max_products;
                if ($limit === null) {
                    return true;
                }
                $currentCount = $team->products()->count();
                return $currentCount < $limit;
                
            case 'transactions':
                $limit = $plan->max_transactions_monthly;
                if ($limit === null) {
                    return true;
                }
                $usage = $this->getUsage($team);
                return $usage['transactions_count'] < $limit;
                
            case 'whatsapp':
                if (!$plan->has_whatsapp) {
                    return false;
                }
                $limit = $plan->max_whatsapp_messages_monthly;
                if ($limit === null) {
                    return true;
                }
                $usage = $this->getUsage($team);
                return $usage['whatsapp_messages_sent'] < $limit;
                
            default:
                return false;
        }
    }

    public function getRemainingQuota(Team $team, string $resource): ?int
    {
        $plan = $this->getCurrentPlan($team);
        
        if (!$plan) {
            return 0;
        }
        
        switch ($resource) {
            case 'users':
                $limit = $plan->max_users;
                if ($limit === null) {
                    return null;
                }
                $currentCount = $team->users()->count();
                return max(0, $limit - $currentCount);
                
            case 'customers':
                $limit = $plan->max_customers;
                if ($limit === null) {
                    return null;
                }
                $currentCount = $team->customers()->count();
                return max(0, $limit - $currentCount);
                
            case 'products':
                $limit = $plan->max_products;
                if ($limit === null) {
                    return null;
                }
                $currentCount = $team->products()->count();
                return max(0, $limit - $currentCount);
                
            case 'transactions':
                $limit = $plan->max_transactions_monthly;
                if ($limit === null) {
                    return null;
                }
                $usage = $this->getUsage($team);
                return max(0, $limit - $usage['transactions_count']);
                
            case 'whatsapp':
                if (!$plan->has_whatsapp) {
                    return 0;
                }
                $limit = $plan->max_whatsapp_messages_monthly;
                if ($limit === null) {
                    return null;
                }
                $usage = $this->getUsage($team);
                return max(0, $limit - $usage['whatsapp_messages_sent']);
                
            default:
                return 0;
        }
    }

    public function clearPlanCache(Team $team): void
    {
        $cacheKey = "team.{$team->id}.current_plan";
        Cache::forget($cacheKey);
    }
}
