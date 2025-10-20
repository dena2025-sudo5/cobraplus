<?php

namespace App\Events;

use App\Models\TeamSubscription;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SubscriptionChanged
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public TeamSubscription $subscription;
    public ?int $previousPlanId;
    public string $changeType; // 'upgrade', 'downgrade', 'cancel', 'activate'

    public function __construct(TeamSubscription $subscription, ?int $previousPlanId = null, string $changeType = 'update')
    {
        $this->subscription = $subscription;
        $this->previousPlanId = $previousPlanId;
        $this->changeType = $changeType;
    }
}
