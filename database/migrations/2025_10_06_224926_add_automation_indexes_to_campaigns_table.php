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
        Schema::table('campaigns', function (Blueprint $table) {
            $table->index(['team_id', 'is_active', 'status'], 'idx_campaigns_automation');
            $table->index(['team_id', 'trigger_type', 'is_active'], 'idx_campaigns_trigger');
        });

        Schema::table('campaign_executions', function (Blueprint $table) {
            $table->index(['team_id', 'scheduled_at', 'status'], 'idx_executions_scheduler');
            $table->index(['campaign_id', 'attempt_number'], 'idx_executions_attempts');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropIndex('idx_campaigns_automation');
            $table->dropIndex('idx_campaigns_trigger');
        });

        Schema::table('campaign_executions', function (Blueprint $table) {
            $table->dropIndex('idx_executions_scheduler');
            $table->dropIndex('idx_executions_attempts');
        });
    }
};
