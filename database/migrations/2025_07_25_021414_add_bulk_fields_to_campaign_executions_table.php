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
        Schema::table('campaign_executions', function (Blueprint $table) {
            // Primeiro remover o índice que usa a coluna status
            $table->dropIndex(['scheduled_at', 'status']);
            // Depois remover a coluna status
            $table->dropColumn('status');
        });
        
        Schema::table('campaign_executions', function (Blueprint $table) {
            $table->string('status')->default('agendada')->after('attempt_number'); // agendada, executando, executada, falhada, cancelada
            $table->timestamp('started_at')->nullable()->after('executed_at');
            $table->timestamp('finished_at')->nullable()->after('started_at');
            $table->integer('total_contacts')->default(0)->after('finished_at');
            $table->integer('messages_sent')->default(0)->after('total_contacts');
            $table->integer('messages_failed')->default(0)->after('messages_sent');
            $table->decimal('progress_percentage', 5, 2)->default(0)->after('messages_failed');
            $table->json('filters_applied')->nullable()->after('progress_percentage');
            $table->string('execution_type', 50)->default('individual')->after('filters_applied'); // 'individual' ou 'bulk'
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaign_executions', function (Blueprint $table) {
            //
        });
    }
};
