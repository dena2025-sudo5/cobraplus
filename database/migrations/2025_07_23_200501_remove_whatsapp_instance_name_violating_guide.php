<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Remove todas as configurações whatsapp_instance_name que violam o guia Evolution API
     * Conforme especificação: nomes devem ser gerados dinamicamente, não persistidos
     */
    public function up(): void
    {
        Log::info('🔧 MIGRATION: Removendo violações do guia Evolution API');
        
        // Remove todas as configurações whatsapp_instance_name que violam o guia
        $deletedCount = DB::table('system_configurations')
            ->where('group', 'whatsapp')
            ->where('key', 'whatsapp_instance_name')
            ->delete();
            
        Log::info('✅ MIGRATION: Configurações removidas', [
            'deleted_count' => $deletedCount,
            'reason' => 'Violação do guia Evolution API - nomes devem ser dinâmicos'
        ]);
        
        // Remove outras configurações relacionadas que podem estar incorretas
        $otherDeleted = DB::table('system_configurations')
            ->where('group', 'whatsapp')
            ->whereIn('key', [
                'instance_name',
                'whatsapp_instance',
                'evolution_instance_name'
            ])
            ->delete();
            
        if ($otherDeleted > 0) {
            Log::info('🧹 MIGRATION: Configurações relacionadas removidas', [
                'deleted_count' => $otherDeleted
            ]);
        }
        
        Log::info('🎉 MIGRATION: Refatoração concluída - sistema agora conforme guia Evolution API');
    }

    /**
     * Reverse the migrations.
     * 
     * Nota: Não há rollback pois as configurações removidas violavam o guia
     * O sistema agora gera nomes dinamicamente conforme especificação
     */
    public function down(): void
    {
        Log::warning('⚠️ MIGRATION ROLLBACK: Não é possível reverter - configurações violavam guia Evolution API');
        
        // Não fazemos rollback pois as configurações removidas estavam incorretas
        // O novo sistema gera nomes dinamicamente conforme especificação
    }
};