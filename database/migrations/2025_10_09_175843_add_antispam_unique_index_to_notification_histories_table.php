<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adiciona índices otimizados para o AntiSpamService
     * Melhora performance das queries de verificação anti-spam
     */
    public function up(): void
    {
        Schema::table('notification_histories', function (Blueprint $table) {
            // Índice composto para verificação "mesma regra + cliente + intervalo de tempo"
            // Usado em: MIN_INTERVAL_BETWEEN_SAME_RULE_MINUTES (60 min)
            $table->index(
                ['notification_rule_id', 'customer_id', 'sent_at'], 
                'idx_antispam_same_rule'
            );
            
            // Índice composto para verificação "qualquer mensagem + cliente + intervalo"
            // Usado em: MIN_INTERVAL_BETWEEN_ANY_MESSAGE_MINUTES (10 min)
            $table->index(
                ['customer_id', 'team_id', 'sent_at'], 
                'idx_antispam_any_message'
            );
        });

        // Log da migration
        DB::statement("
            -- Migration executada: Add Anti-Spam Indexes
            -- Data: " . now() . "
            -- Objetivo: Otimizar queries do AntiSpamService
            -- Índices criados:
            --   1. idx_antispam_same_rule (rule + customer + time)
            --   2. idx_antispam_any_message (customer + team + time)
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notification_histories', function (Blueprint $table) {
            $table->dropIndex('idx_antispam_same_rule');
            $table->dropIndex('idx_antispam_any_message');
        });
    }
};
