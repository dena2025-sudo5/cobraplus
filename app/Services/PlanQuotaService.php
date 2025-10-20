<?php

namespace App\Services;

use App\Models\Team;
use App\Models\SubscriptionPlan;
use App\Models\PlanUsageMonthly;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Exception;

class PlanQuotaService
{
    private PlanContext $planContext;
    
    private const VALID_RESOURCES = [
        'users',
        'customers',
        'products',
        'transactions',
        'whatsapp'
    ];
    
    public function __construct(PlanContext $planContext)
    {
        $this->planContext = $planContext;
    }

    public function checkAndIncrement(Team $team, string $resource, int $amount = 1, ?string $idempotencyKey = null): array
    {
        // Validar recurso antes de qualquer processamento
        if (!in_array($resource, self::VALID_RESOURCES)) {
            Log::error('PlanQuotaService: Recurso inválido rejeitado', [
                'team_id' => $team->id,
                'resource' => $resource,
                'valid_resources' => self::VALID_RESOURCES
            ]);
            
            return [
                'success' => false,
                'error' => 'invalid_resource',
                'message' => 'Recurso não reconhecido pelo sistema'
            ];
        }
        
        try {
            $result = DB::transaction(function () use ($team, $resource, $amount, $idempotencyKey) {
                // Super admins têm acesso ilimitado - verificar ANTES de checar plano
                if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->hasRole('super-admin', $team)) {
                    $result = [
                        'success' => true,
                        'limit' => null,
                        'remaining' => null,
                        'unlimited' => true,
                        'message' => 'Super admin: acesso ilimitado'
                    ];
                    
                    // Preservar idempotência se houver key
                    if ($idempotencyKey) {
                        try {
                            DB::table('plan_usage_increments')->insert([
                                'team_id' => $team->id,
                                'period_month' => now()->format('Y-m-01'),
                                'resource' => $resource,
                                'idempotency_key' => $idempotencyKey,
                                'result' => json_encode($result),
                                'created_at' => now(),
                                'updated_at' => now()
                            ]);
                        } catch (\Illuminate\Database\QueryException $e) {
                            // Se já existe, ignorar (idempotency)
                        }
                    }
                    
                    Log::info('PlanQuotaService: Super admin bypass ativado', [
                        'team_id' => $team->id,
                        'resource' => $resource,
                        'user_id' => \Illuminate\Support\Facades\Auth::id()
                    ]);
                    
                    return $result;
                }
                
                if ($idempotencyKey) {
                    try {
                        DB::table('plan_usage_increments')->insert([
                            'team_id' => $team->id,
                            'period_month' => now()->format('Y-m-01'),
                            'resource' => $resource,
                            'idempotency_key' => $idempotencyKey,
                            'result' => null,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                    } catch (\Illuminate\Database\QueryException $e) {
                        if ($e->getCode() === '23000' || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062)) {
                            $existing = DB::table('plan_usage_increments')
                                ->where('team_id', $team->id)
                                ->where('idempotency_key', $idempotencyKey)
                                ->where('period_month', now()->format('Y-m-01'))
                                ->where('resource', $resource)
                                ->first();
                            
                            if ($existing && $existing->result) {
                                $existingData = json_decode($existing->result, true);
                                
                                if ($existing->period_month !== now()->format('Y-m-01') || $existing->resource !== $resource) {
                                    Log::warning('PlanQuotaService: Idempotency key reutilizado em contexto diferente', [
                                        'team_id' => $team->id,
                                        'idempotency_key' => $idempotencyKey,
                                        'existing_period' => $existing->period_month,
                                        'existing_resource' => $existing->resource,
                                        'current_period' => now()->format('Y-m-01'),
                                        'current_resource' => $resource
                                    ]);
                                    
                                    return [
                                        'success' => false,
                                        'error' => 'idempotency_conflict',
                                        'message' => 'Chave de idempotência reutilizada em contexto diferente'
                                    ];
                                }
                                
                                Log::info('PlanQuotaService: Requisição idempotente detectada, retornando resultado anterior', [
                                    'team_id' => $team->id,
                                    'idempotency_key' => $idempotencyKey,
                                    'previous_result' => $existing->result
                                ]);
                                
                                return $existingData;
                            }
                        } else {
                            throw $e;
                        }
                    }
                }
                
                $plan = $this->planContext->getCurrentPlan($team);
                
                if (!$plan) {
                    return [
                        'success' => false,
                        'error' => 'no_active_plan',
                        'message' => 'Nenhum plano ativo encontrado',
                        'remaining' => 0
                    ];
                }

                if ($resource === 'whatsapp' && !$plan->has_whatsapp) {
                    return [
                        'success' => false,
                        'error' => 'feature_not_available',
                        'message' => 'WhatsApp não disponível no seu plano',
                        'remaining' => 0
                    ];
                }

                $limit = $this->getLimit($plan, $resource);
                $currentMonth = now()->format('Y-m-01');
                
                if ($limit === null) {
                    $result = [
                        'success' => true,
                        'limit' => null,
                        'remaining' => null,
                        'unlimited' => true,
                        'message' => 'Recurso ilimitado'
                    ];
                    
                    if ($idempotencyKey) {
                        DB::table('plan_usage_increments')
                            ->where('team_id', $team->id)
                            ->where('idempotency_key', $idempotencyKey)
                            ->where('period_month', $currentMonth)
                            ->where('resource', $resource)
                            ->update(['result' => json_encode($result)]);
                    }
                    
                    return $result;
                }
                
                $usage = $this->getOrCreateUsageRowWithLock($team->id, $currentMonth);
                
                $currentUsage = $this->getCurrentUsage($usage, $resource);
                $newUsage = $currentUsage + $amount;
                
                if ($newUsage > $limit) {
                    $remaining = max(0, $limit - $currentUsage);
                    
                    Log::warning('PlanQuotaService: Limite excedido', [
                        'team_id' => $team->id,
                        'resource' => $resource,
                        'current' => $currentUsage,
                        'limit' => $limit,
                        'attempted' => $amount,
                        'remaining' => $remaining,
                        'idempotency_key' => $idempotencyKey
                    ]);
                    
                    return [
                        'success' => false,
                        'error' => 'quota_exceeded',
                        'message' => "Limite de {$this->getResourceLabel($resource)} excedido",
                        'current' => $currentUsage,
                        'limit' => $limit,
                        'remaining' => $remaining
                    ];
                }

                $this->setUsage($usage, $resource, $newUsage);
                $usage->save();
                
                $remaining = $limit - $newUsage;
                
                Log::info('PlanQuotaService: Incremento bem-sucedido', [
                    'team_id' => $team->id,
                    'resource' => $resource,
                    'previous' => $currentUsage,
                    'increment' => $amount,
                    'new_usage' => $newUsage,
                    'remaining' => $remaining,
                    'idempotency_key' => $idempotencyKey
                ]);
                
                $result = [
                    'success' => true,
                    'current' => $newUsage,
                    'limit' => $limit,
                    'remaining' => $remaining
                ];
                
                if ($limit === null || $limit <= 0) {
                    if ($idempotencyKey) {
                        DB::table('plan_usage_increments')
                            ->where('team_id', $team->id)
                            ->where('idempotency_key', $idempotencyKey)
                            ->where('period_month', now()->format('Y-m-01'))
                            ->where('resource', $resource)
                            ->update([
                                'result' => json_encode($result),
                                'updated_at' => now()
                            ]);
                    }
                    return $result;
                }
                
                $result['percentage'] = ($newUsage / $limit) * 100;
                
                if ($idempotencyKey) {
                    DB::table('plan_usage_increments')
                        ->where('team_id', $team->id)
                        ->where('idempotency_key', $idempotencyKey)
                        ->where('period_month', now()->format('Y-m-01'))
                        ->where('resource', $resource)
                        ->update([
                            'result' => json_encode($result),
                            'updated_at' => now()
                        ]);
                }
                
                $usagePercent = ($newUsage / $limit) * 100;
                
                if ($usagePercent >= 80 && $usagePercent < 100) {
                    $cacheKey = "quota_warning_80_{$team->id}_{$resource}";
                    if (!Cache::has($cacheKey)) {
                        $this->notifyQuotaWarning($team, $resource, 80, $newUsage, $limit);
                        Cache::put($cacheKey, true, now()->addDay());
                    }
                }
                
                if ($usagePercent >= 100) {
                    $cacheKey = "quota_warning_100_{$team->id}_{$resource}";
                    if (!Cache::has($cacheKey)) {
                        $this->notifyQuotaWarning($team, $resource, 100, $newUsage, $limit);
                        Cache::put($cacheKey, true, now()->addDay());
                    }
                }
                
                return $result;
            });
            
            return $result;
            
        } catch (Exception $e) {
            Log::error('PlanQuotaService: Erro ao incrementar', [
                'team_id' => $team->id,
                'resource' => $resource,
                'amount' => $amount,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'error' => 'system_error',
                'message' => 'Erro ao verificar quota'
            ];
        }
    }
    
    private function getOrCreateUsageRowWithLock(int $teamId, string $periodMonth): PlanUsageMonthly
    {
        $usage = PlanUsageMonthly::where('team_id', $teamId)
            ->where('period_month', $periodMonth)
            ->lockForUpdate()
            ->first();
        
        if ($usage) {
            return $usage;
        }
        
        try {
            $usage = PlanUsageMonthly::create([
                'team_id' => $teamId,
                'period_month' => $periodMonth,
                'whatsapp_messages_sent' => 0,
                'transactions_count' => 0,
            ]);
            
            return $usage;
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23000' || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062)) {
                $usage = PlanUsageMonthly::where('team_id', $teamId)
                    ->where('period_month', $periodMonth)
                    ->lockForUpdate()
                    ->first();
                
                if ($usage) {
                    Log::info('PlanQuotaService: Row criado por request concorrente, usando existente', [
                        'team_id' => $teamId,
                        'period_month' => $periodMonth
                    ]);
                    return $usage;
                }
            }
            
            throw $e;
        }
    }

    public function canPerformAction(Team $team, string $resource, int $amount = 1): array
    {
        // Validar recurso antes de qualquer processamento
        if (!in_array($resource, self::VALID_RESOURCES)) {
            Log::error('PlanQuotaService: Recurso inválido rejeitado em canPerformAction', [
                'team_id' => $team->id,
                'resource' => $resource,
                'valid_resources' => self::VALID_RESOURCES
            ]);
            
            return [
                'allowed' => false,
                'error' => 'invalid_resource',
                'message' => 'Recurso não reconhecido pelo sistema'
            ];
        }
        
        // Super admins têm acesso ilimitado - verificar ANTES de checar plano
        if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->hasRole('super-admin', $team)) {
            Log::info('PlanQuotaService::canPerformAction: Super admin bypass ativado', [
                'team_id' => $team->id,
                'resource' => $resource,
                'user_id' => \Illuminate\Support\Facades\Auth::id()
            ]);
            
            return [
                'allowed' => true,
                'remaining' => null,
                'unlimited' => true
            ];
        }
        
        $plan = $this->planContext->getCurrentPlan($team);
        
        if (!$plan) {
            return [
                'allowed' => false,
                'error' => 'no_active_plan',
                'message' => 'Nenhum plano ativo encontrado'
            ];
        }

        if ($resource === 'whatsapp' && !$plan->has_whatsapp) {
            return [
                'allowed' => false,
                'error' => 'feature_not_available',
                'message' => 'WhatsApp não disponível no seu plano'
            ];
        }

        $limit = $this->getLimit($plan, $resource);
        
        if ($limit === null) {
            return [
                'allowed' => true,
                'remaining' => null,
                'unlimited' => true
            ];
        }

        if (in_array($resource, ['users', 'customers', 'products'])) {
            $currentCount = $this->getCountableResourceCount($team, $resource);
            $allowed = ($currentCount + $amount) <= $limit;
            $remaining = max(0, $limit - $currentCount);
            
            return [
                'allowed' => $allowed,
                'current' => $currentCount,
                'limit' => $limit,
                'remaining' => $remaining,
                'error' => $allowed ? null : 'quota_exceeded',
                'message' => $allowed ? null : "Limite de {$this->getResourceLabel($resource)} excedido"
            ];
        }

        $usage = PlanUsageMonthly::getCurrentMonthUsage($team->id);
        $currentUsage = $this->getCurrentUsage($usage, $resource);
        $allowed = ($currentUsage + $amount) <= $limit;
        $remaining = max(0, $limit - $currentUsage);
        
        return [
            'allowed' => $allowed,
            'current' => $currentUsage,
            'limit' => $limit,
            'remaining' => $remaining,
            'error' => $allowed ? null : 'quota_exceeded',
            'message' => $allowed ? null : "Limite de {$this->getResourceLabel($resource)} excedido"
        ];
    }

    private function getLimit(SubscriptionPlan $plan, string $resource): ?int
    {
        return match($resource) {
            'users' => $plan->max_users,
            'customers' => $plan->max_customers,
            'products' => $plan->max_products,
            'transactions' => $plan->max_transactions_monthly,
            'whatsapp' => $plan->max_whatsapp_messages_monthly,
            default => null
        };
    }

    private function getCurrentUsage(PlanUsageMonthly $usage, string $resource): int
    {
        return match($resource) {
            'transactions' => $usage->transactions_count,
            'whatsapp' => $usage->whatsapp_messages_sent,
            default => 0
        };
    }

    private function setUsage(PlanUsageMonthly $usage, string $resource, int $value): void
    {
        match($resource) {
            'transactions' => $usage->transactions_count = $value,
            'whatsapp' => $usage->whatsapp_messages_sent = $value,
            default => null
        };
    }

    private function incrementUsage(Team $team, string $resource, int $amount): void
    {
        $usage = PlanUsageMonthly::getCurrentMonthUsage($team->id);
        
        match($resource) {
            'transactions' => $usage->increment('transactions_count', $amount),
            'whatsapp' => $usage->increment('whatsapp_messages_sent', $amount),
            default => null
        };
    }

    private function getCountableResourceCount(Team $team, string $resource): int
    {
        return match($resource) {
            'users' => $team->users()->count(),
            'customers' => $team->customers()->count(),
            'products' => $team->products()->count(),
            default => 0
        };
    }

    private function getResourceLabel(string $resource): string
    {
        return match($resource) {
            'users' => 'usuários',
            'customers' => 'clientes',
            'products' => 'produtos',
            'transactions' => 'transações mensais',
            'whatsapp' => 'mensagens WhatsApp mensais',
            default => $resource
        };
    }

    private function notifyQuotaWarning(Team $team, string $resourceType, int $threshold, int $currentUsage, int $limit): void
    {
        $plan = $this->planContext->getCurrentPlan($team);
        
        foreach ($team->users as $user) {
            $user->notify(new \App\Notifications\QuotaWarningNotification([
                'team_id' => $team->id,
                'team_name' => $team->name,
                'resource' => $resourceType,
                'threshold' => $threshold,
                'current' => $currentUsage,
                'limit' => $limit,
                'plan_name' => $plan->name ?? 'Plano atual'
            ]));
        }
    }

    public function getQuotaStatus(Team $team): array
    {
        $plan = $this->planContext->getCurrentPlan($team);
        
        if (!$plan) {
            return [
                'has_plan' => false,
                'quotas' => []
            ];
        }

        $usage = PlanUsageMonthly::getCurrentMonthUsage($team->id);
        
        $quotas = [];
        
        $resources = ['users', 'customers', 'products', 'transactions', 'whatsapp'];
        
        foreach ($resources as $resource) {
            if ($resource === 'whatsapp' && !$plan->has_whatsapp) {
                continue;
            }
            
            $limit = $this->getLimit($plan, $resource);
            
            if ($limit === null) {
                $quotas[$resource] = [
                    'unlimited' => true,
                    'current' => 0,
                    'limit' => null,
                    'remaining' => null,
                    'percentage' => 0
                ];
                continue;
            }
            
            if (in_array($resource, ['users', 'customers', 'products'])) {
                $current = $this->getCountableResourceCount($team, $resource);
            } else {
                $current = $this->getCurrentUsage($usage, $resource);
            }
            
            $remaining = max(0, $limit - $current);
            $percentage = $limit > 0 ? ($current / $limit) * 100 : 0;
            
            $quotas[$resource] = [
                'unlimited' => false,
                'current' => $current,
                'limit' => $limit,
                'remaining' => $remaining,
                'percentage' => round($percentage, 2),
                'label' => $this->getResourceLabel($resource)
            ];
        }
        
        return [
            'has_plan' => true,
            'plan_name' => $plan->name,
            'plan_code' => $plan->plan_code,
            'quotas' => $quotas
        ];
    }
}
