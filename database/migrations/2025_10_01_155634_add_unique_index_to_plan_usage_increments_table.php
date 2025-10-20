<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('plan_usage_increments', function (Blueprint $table) {
            $table->unique(
                ['team_id', 'period_month', 'resource', 'idempotency_key'],
                'plan_usage_increments_unique_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plan_usage_increments', function (Blueprint $table) {
            $table->dropUnique('plan_usage_increments_unique_idx');
        });
    }
};
