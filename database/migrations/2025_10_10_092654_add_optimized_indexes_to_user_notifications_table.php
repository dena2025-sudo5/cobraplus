<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adiciona índices otimizados para:
     * 1. Melhorar performance de exclusões (user_id + team_id)
     * 2. Suportar Global Scope de tenant isolation
     * 3. Otimizar limpeza automática de notificações antigas
     * 4. Acelerar queries de listagem e contagem
     */
    public function up(): void
    {
        Schema::table('user_notifications', function (Blueprint $table) {
            // Índice composto otimizado para exclusões e Global Scope
            // Usado em: deleteUserNotification, deleteAllUserNotifications, TeamScope
            $table->index(['user_id', 'team_id'], 'idx_user_team');
            
            // Índice composto para queries filtradas por team, user e status de leitura
            // Usado em: userNotifications (listagem paginada)
            $table->index(['team_id', 'user_id', 'read'], 'idx_team_user_read');
            
            // Índice em created_at para limpeza automática de notificações antigas
            // Usado em: Job de limpeza automática (CleanupOldUserNotifications)
            $table->index('created_at', 'idx_created_at');
            
            // Índice composto para queries de contagem por team e user
            // Usado em: userNotifications (stats)
            $table->index(['team_id', 'user_id', 'created_at'], 'idx_team_user_created');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_notifications', function (Blueprint $table) {
            $table->dropIndex('idx_user_team');
            $table->dropIndex('idx_team_user_read');
            $table->dropIndex('idx_created_at');
            $table->dropIndex('idx_team_user_created');
        });
    }
};
