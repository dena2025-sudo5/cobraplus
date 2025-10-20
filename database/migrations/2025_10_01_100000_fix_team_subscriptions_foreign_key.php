<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('team_subscriptions', 'subscription_plan_id')) {
            if (!Schema::hasColumn('team_subscriptions', 'plan_id')) {
                Schema::table('team_subscriptions', function (Blueprint $table) {
                    $table->unsignedBigInteger('plan_id')->nullable()->after('team_id');
                });
            }
            
            DB::statement('UPDATE team_subscriptions SET plan_id = subscription_plan_id WHERE plan_id IS NULL');
            
            Schema::table('team_subscriptions', function (Blueprint $table) {
                $table->dropColumn('subscription_plan_id');
            });
        }
        
        if (!Schema::hasColumn('team_subscriptions', 'plan_id')) {
            Schema::table('team_subscriptions', function (Blueprint $table) {
                $table->unsignedBigInteger('plan_id')->after('team_id');
            });
        }
        
        try {
            Schema::table('team_subscriptions', function (Blueprint $table) {
                $table->foreign('plan_id')
                    ->references('id')
                    ->on('subscription_plans')
                    ->onDelete('restrict');
            });
        } catch (\Exception $e) {
            // Foreign key já existe, ignorar
        }
    }

    public function down(): void
    {
        Schema::table('team_subscriptions', function (Blueprint $table) {
            if (Schema::hasColumn('team_subscriptions', 'plan_id')) {
                $table->dropForeign(['plan_id']);
            }
            
            $table->unsignedBigInteger('subscription_plan_id')->nullable()->after('team_id');
        });
        
        DB::statement('UPDATE team_subscriptions SET subscription_plan_id = plan_id WHERE subscription_plan_id IS NULL');
    }
};
