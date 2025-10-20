<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\SubscriptionPlan;
use App\Models\TeamSubscription;
use Illuminate\Database\Seeder;

class TeamSubscriptionSeeder extends Seeder
{
    public function run(): void
    {
        $team = Team::first();
        $trialPlan = SubscriptionPlan::where('name', 'Trial')->first();
        
        if ($team && $trialPlan) {
            TeamSubscription::create([
                'team_id' => $team->id,
                'plan_id' => $trialPlan->id,
                'starts_at' => now(),
                'ends_at' => now()->addDays(7),
                'status' => 'trial',
                'payment_data' => null,
            ]);
        }
    }
}