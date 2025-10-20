<?php

namespace App\Jobs;

use App\Models\Team;
use App\Models\PlanUsageMonthly;
use App\Services\PlanContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class CheckUsageLimits implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 300;

    protected array $thresholds = [80, 100];

    public function __construct()
    {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        try {
            Log::info('CheckUsageLimits: Iniciando verificação de limites de uso');

            $planContext = app(PlanContext::class);
            $teams = Team::whereHas('teamSubscription', function($query) {
                $query->where('status', 'active');
            })->get();

            $notificationsCount = 0;

            foreach ($teams as $team) {
                $plan = $planContext->getCurrentPlan($team);
                
                if (!$plan) {
                    continue;
                }

                $usage = PlanUsageMonthly::getCurrentMonthUsage($team->id);
                $period = now()->format('Y-m');

                foreach ($this->thresholds as $threshold) {
                    if ($plan->max_whatsapp_messages_monthly) {
                        $this->checkResourceLimit(
                            $team,
                            'whatsapp_messages',
                            $usage->whatsapp_messages_sent,
                            $plan->max_whatsapp_messages_monthly,
                            $threshold,
                            $period
                        );
                    }

                    if ($plan->max_transactions_monthly) {
                        $this->checkResourceLimit(
                            $team,
                            'transactions',
                            $usage->transactions_count,
                            $plan->max_transactions_monthly,
                            $threshold,
                            $period
                        );
                    }

                    if ($plan->max_customers) {
                        $currentCustomers = $team->customers()->count();
                        $this->checkResourceLimit(
                            $team,
                            'customers',
                            $currentCustomers,
                            $plan->max_customers,
                            $threshold,
                            $period
                        );
                    }

                    if ($plan->max_products) {
                        $currentProducts = $team->products()->count();
                        $this->checkResourceLimit(
                            $team,
                            'products',
                            $currentProducts,
                            $plan->max_products,
                            $threshold,
                            $period
                        );
                    }

                    if ($plan->max_users) {
                        $currentUsers = $team->users()->count();
                        $this->checkResourceLimit(
                            $team,
                            'users',
                            $currentUsers,
                            $plan->max_users,
                            $threshold,
                            $period
                        );
                    }
                }
            }

            Log::info('CheckUsageLimits: Verificação concluída', [
                'teams_checked' => $teams->count(),
                'notifications_sent' => $notificationsCount
            ]);

        } catch (\Exception $e) {
            Log::error('CheckUsageLimits: Erro ao verificar limites', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            throw $e;
        }
    }

    private function checkResourceLimit(
        Team $team,
        string $resource,
        int $current,
        int $limit,
        int $threshold,
        string $period
    ): void {
        if ($limit === 0) {
            return;
        }

        $percentage = ($current / $limit) * 100;

        if ($percentage < $threshold) {
            return;
        }

        $notificationKey = "usage_limit_{$resource}_{$threshold}_{$period}_{$team->id}";

        if (\Cache::has($notificationKey)) {
            return;
        }

        $resourceNames = [
            'whatsapp_messages' => 'mensagens WhatsApp',
            'transactions' => 'transações financeiras',
            'customers' => 'clientes',
            'products' => 'produtos',
            'users' => 'usuários'
        ];

        $resourceName = $resourceNames[$resource] ?? $resource;

        foreach ($team->users as $user) {
            $user->notify(new \App\Notifications\UsageLimitNotification([
                'team_id' => $team->id,
                'team_name' => $team->name,
                'resource' => $resourceName,
                'current' => $current,
                'limit' => $limit,
                'percentage' => round($percentage, 1),
                'threshold' => $threshold,
                'period' => $period
            ]));
        }

        \Cache::put($notificationKey, true, now()->addDay());

        Log::info('CheckUsageLimits: Notificação enviada', [
            'team_id' => $team->id,
            'resource' => $resource,
            'current' => $current,
            'limit' => $limit,
            'threshold' => $threshold,
            'percentage' => round($percentage, 1)
        ]);
    }

    public function failed(\Exception $exception): void
    {
        Log::error('CheckUsageLimits: Job falhou', [
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}
