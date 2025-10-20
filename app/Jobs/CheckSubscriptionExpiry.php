<?php

namespace App\Jobs;

use App\Models\TeamSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CheckSubscriptionExpiry implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 300;

    protected array $notificationDays = [7, 3, 1, 0, -1, -3, -7];

    public function __construct()
    {
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        try {
            Log::info('CheckSubscriptionExpiry: Iniciando verificação de expirações');

            $today = Carbon::today();
            $notificationsCount = 0;

            $subscriptions = TeamSubscription::where('status', 'active')
                ->whereNotNull('ends_at')
                ->with(['team.users', 'plan'])
                ->get();

            foreach ($subscriptions as $subscription) {
                $daysToExpiry = $today->diffInDays($subscription->ends_at, false);
                
                foreach ($this->notificationDays as $notificationDay) {
                    if ($daysToExpiry == $notificationDay) {
                        $this->sendExpiryNotification($subscription, $notificationDay);
                        $notificationsCount++;
                        break;
                    }
                }

                if ($subscription->isExpired() && $subscription->status === 'active') {
                    $this->expireSubscription($subscription);
                }
            }

            Log::info('CheckSubscriptionExpiry: Verificação concluída', [
                'subscriptions_checked' => $subscriptions->count(),
                'notifications_sent' => $notificationsCount
            ]);

        } catch (\Exception $e) {
            Log::error('CheckSubscriptionExpiry: Erro ao verificar expirações', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            throw $e;
        }
    }

    private function sendExpiryNotification(TeamSubscription $subscription, int $daysToExpiry): void
    {
        $notificationKey = "subscription_expiry_{$subscription->id}_{$daysToExpiry}";

        if (\Cache::has($notificationKey)) {
            return;
        }

        foreach ($subscription->team->users as $user) {
            $user->notify(new \App\Notifications\SubscriptionExpiryNotification([
                'team_id' => $subscription->team_id,
                'team_name' => $subscription->team->name,
                'plan_name' => $subscription->plan->name,
                'ends_at' => $subscription->ends_at->format('d/m/Y'),
                'days_to_expiry' => $daysToExpiry,
                'is_expired' => $daysToExpiry <= 0
            ]));
        }

        \Cache::put($notificationKey, true, now()->addDay());

        Log::info('CheckSubscriptionExpiry: Notificação enviada', [
            'subscription_id' => $subscription->id,
            'team_id' => $subscription->team_id,
            'days_to_expiry' => $daysToExpiry
        ]);
    }

    private function expireSubscription(TeamSubscription $subscription): void
    {
        $previousPlanId = $subscription->plan_id;
        
        $subscription->update(['status' => 'cancelled']);
        
        // Disparar evento SubscriptionChanged
        event(new \App\Events\SubscriptionChanged(
            $subscription, 
            $previousPlanId, 
            'cancel'
        ));

        Log::warning('CheckSubscriptionExpiry: Assinatura expirada e evento disparado', [
            'subscription_id' => $subscription->id,
            'team_id' => $subscription->team_id,
            'ended_at' => $subscription->ends_at->toDateString()
        ]);
    }

    public function failed(\Exception $exception): void
    {
        Log::error('CheckSubscriptionExpiry: Job falhou', [
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}
