<?php

namespace App\Listeners;

use App\Events\SubscriptionChanged;
use App\Models\PlanUsageMonthly;
use App\Services\PlanContext;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class HandleSubscriptionChange
{
    public function handle(SubscriptionChanged $event): void
    {
        $subscription = $event->subscription;
        $team = $subscription->team;
        $newPlan = $subscription->plan;
        
        Log::info('HandleSubscriptionChange: Processando mudança de assinatura', [
            'team_id' => $team->id,
            'new_plan_id' => $newPlan->id,
            'previous_plan_id' => $event->previousPlanId,
            'change_type' => $event->changeType
        ]);

        Cache::forget("team.{$team->id}.current_plan");

        if ($event->changeType === 'downgrade' || $event->changeType === 'cancel') {
            $this->enforceNewLimits($team, $newPlan);
            $this->cleanupStorage($team, $newPlan);
        }

        $this->validateCurrentUsage($team, $newPlan);

        Log::info('HandleSubscriptionChange: Mudança processada com sucesso', [
            'team_id' => $team->id,
            'new_plan' => $newPlan->name
        ]);
    }

    private function enforceNewLimits($team, $plan): void
    {
        Log::info('HandleSubscriptionChange: Aplicando novos limites', [
            'team_id' => $team->id,
            'plan' => $plan->name
        ]);

        if ($plan->max_users !== null) {
            $currentUsers = $team->users()->count();
            if ($currentUsers > $plan->max_users) {
                Log::warning('HandleSubscriptionChange: Time excede limite de usuários', [
                    'team_id' => $team->id,
                    'current' => $currentUsers,
                    'limit' => $plan->max_users
                ]);
            }
        }

        if ($plan->max_customers !== null) {
            $currentCustomers = $team->customers()->count();
            if ($currentCustomers > $plan->max_customers) {
                Log::warning('HandleSubscriptionChange: Time excede limite de clientes', [
                    'team_id' => $team->id,
                    'current' => $currentCustomers,
                    'limit' => $plan->max_customers
                ]);
            }
        }

        if ($plan->max_products !== null) {
            $currentProducts = $team->products()->count();
            if ($currentProducts > $plan->max_products) {
                Log::warning('HandleSubscriptionChange: Time excede limite de produtos', [
                    'team_id' => $team->id,
                    'current' => $currentProducts,
                    'limit' => $plan->max_products
                ]);
            }
        }

        if (!$plan->has_whatsapp) {
            Log::info('HandleSubscriptionChange: WhatsApp não disponível no novo plano', [
                'team_id' => $team->id
            ]);
        }
    }

    private function cleanupStorage($team, $plan): void
    {
        Log::info('HandleSubscriptionChange: Limpando storage para novo plano', [
            'team_id' => $team->id,
            'plan' => $plan->name
        ]);

        $usage = PlanUsageMonthly::getCurrentMonthUsage($team->id);

        if ($plan->max_whatsapp_messages_monthly !== null && $usage->whatsapp_messages_sent > $plan->max_whatsapp_messages_monthly) {
            $usage->whatsapp_messages_sent = $plan->max_whatsapp_messages_monthly;
            $usage->save();
            
            Log::info('HandleSubscriptionChange: Uso de WhatsApp ajustado para novo limite', [
                'team_id' => $team->id,
                'new_limit' => $plan->max_whatsapp_messages_monthly
            ]);
        }

        if ($plan->max_transactions_monthly !== null && $usage->transactions_count > $plan->max_transactions_monthly) {
            $usage->transactions_count = $plan->max_transactions_monthly;
            $usage->save();
            
            Log::info('HandleSubscriptionChange: Uso de transações ajustado para novo limite', [
                'team_id' => $team->id,
                'new_limit' => $plan->max_transactions_monthly
            ]);
        }

        $teamPath = "teams/{$team->id}";
        if (Storage::exists($teamPath)) {
            $files = Storage::allFiles($teamPath);
            $totalSize = 0;
            foreach ($files as $file) {
                $totalSize += Storage::size($file);
            }

            $maxStorage = $plan->max_storage_gb ?? 1;
            $maxSizeBytes = $maxStorage * 1024 * 1024 * 1024;

            if ($totalSize > $maxSizeBytes) {
                Log::warning('HandleSubscriptionChange: Storage excede limite do novo plano', [
                    'team_id' => $team->id,
                    'current_size_mb' => round($totalSize / (1024 * 1024), 2),
                    'max_size_gb' => $maxStorage
                ]);
            }
        }
    }

    private function validateCurrentUsage($team, $plan): void
    {
        $planContext = app(PlanContext::class);
        $usage = PlanUsageMonthly::getCurrentMonthUsage($team->id);

        $resources = [
            'whatsapp' => [
                'current' => $usage->whatsapp_messages_sent,
                'limit' => $plan->max_whatsapp_messages_monthly
            ],
            'transactions' => [
                'current' => $usage->transactions_count,
                'limit' => $plan->max_transactions_monthly
            ],
            'customers' => [
                'current' => $team->customers()->count(),
                'limit' => $plan->max_customers
            ],
            'products' => [
                'current' => $team->products()->count(),
                'limit' => $plan->max_products
            ],
            'users' => [
                'current' => $team->users()->count(),
                'limit' => $plan->max_users
            ]
        ];

        foreach ($resources as $resource => $data) {
            if ($data['limit'] !== null && $data['current'] > $data['limit']) {
                Log::warning('HandleSubscriptionChange: Uso atual excede limite do novo plano', [
                    'team_id' => $team->id,
                    'resource' => $resource,
                    'current' => $data['current'],
                    'limit' => $data['limit']
                ]);

                foreach ($team->users as $user) {
                    $user->notify(new \App\Notifications\PlanLimitExceededNotification([
                        'team_id' => $team->id,
                        'team_name' => $team->name,
                        'resource' => $resource,
                        'current' => $data['current'],
                        'limit' => $data['limit'],
                        'plan_name' => $plan->name
                    ]));
                }
            }
        }
    }
}
