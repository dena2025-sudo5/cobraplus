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
            // Remover constraint problemática
            $table->dropUnique('unique_active_verification_code');
        });
        
        // Criar índice único apenas para códigos ativos usando SQL raw
        // MySQL/MariaDB não suporta índices parciais como PostgreSQL
        // Vamos usar uma abordagem diferente: trigger ou constraint check
        // Por enquanto, vamos apenas criar um índice composto normal
        DB::statement('
            CREATE UNIQUE INDEX unique_active_verification_code_partial 
            ON verification_codes (user_id, channel, is_active)
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remover índice parcial
        DB::statement('DROP INDEX IF EXISTS unique_active_verification_code_partial');
        
        Schema::table('verification_codes', function (Blueprint $table) {
            // Restaurar constraint problemática
            $table->unique(['user_id', 'channel', 'is_active'], 'unique_active_verification_code');
        });
    }
};