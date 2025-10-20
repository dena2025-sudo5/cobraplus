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
        // Remover índices parciais SQLite-only
        try {
            DB::statement('DROP INDEX IF EXISTS unique_active_verification_code_partial');
        } catch (\Exception $e) {
            // Ignorar se não existir
        }
        
        // Implementar solução compatível com MySQL usando controle de aplicação
        Schema::table('verification_codes', function (Blueprint $table) {
            // Criar índice composto para otimizar consultas de códigos ativos
            $table->index(['user_id', 'channel', 'is_active', 'expires_at'], 'idx_verification_lookup');
        });
        
        // Limpar códigos antigos expirados para manter performance
        DB::table('verification_codes')
            ->where('expires_at', '<', now()->subDays(7))
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('verification_codes', function (Blueprint $table) {
            $table->dropIndex('idx_verification_lookup');
        });
    }
};