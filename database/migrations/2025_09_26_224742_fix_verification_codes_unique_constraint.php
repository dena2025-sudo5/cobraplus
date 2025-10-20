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
        Schema::table('verification_codes', function (Blueprint $table) {
            // Adicionar campo is_active para controle efetivo  
            if (!Schema::hasColumn('verification_codes', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('consumed_at');
            }
        });
        
        // Atualizar códigos existentes consumidos para is_active = false
        \DB::table('verification_codes')
            ->whereNotNull('consumed_at')
            ->update(['is_active' => false]);
            
        Schema::table('verification_codes', function (Blueprint $table) {
            // Criar índice único para garantir apenas um código ativo por usuário/canal
            $table->unique(['user_id', 'channel', 'is_active'], 'unique_active_verification_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('verification_codes', function (Blueprint $table) {
            // Remover nova constraint
            $table->dropUnique('unique_active_verification_code');
            
            // Remover campo is_active
            $table->dropColumn('is_active');
        });
    }
};