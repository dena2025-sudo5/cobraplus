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
        Schema::table('user_notifications', function (Blueprint $table) {
            // Adicionar coluna dismissed_at para marcar notificações dispensadas pelo usuário
            // Ao invés de deletar (hard delete), marcamos quando foi dispensada
            // Isso evita que notificações reapareçam como spam
            $table->timestamp('dismissed_at')->nullable()->after('read');
            
            // Índice para otimizar queries que filtram dismissed
            $table->index(['user_id', 'team_id', 'dismissed_at'], 'idx_user_team_dismissed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_notifications', function (Blueprint $table) {
            $table->dropIndex('idx_user_team_dismissed');
            $table->dropColumn('dismissed_at');
        });
    }
};
