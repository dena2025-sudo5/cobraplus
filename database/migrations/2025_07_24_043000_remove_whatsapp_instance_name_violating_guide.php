<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\SystemConfiguration;

return new class extends Migration
{
    /**
     * Migration para remover persistência de whatsapp_instance_name
     * CONFORME GUIA EVOLUTION API - instâncias devem usar apenas padrão tenant-{id}-{slug}
     */
    public function up(): void
    {
        // Remove todas as configurações whatsapp_instance_name que violam o guia
        SystemConfiguration::query()
            ->where('group', 'whatsapp')
            ->where('key', 'whatsapp_instance_name')
            ->delete();

        // Log da ação para auditoria
        \Illuminate\Support\Facades\Log::info('Migration: Removidas configurações whatsapp_instance_name conforme guia Evolution API', [
            'timestamp' => now()->toISOString(),
            'migration' => '2025_07_24_043000_remove_whatsapp_instance_name_violating_guide'
        ]);
    }

    /**
     * Reverse the migrations (não recomendado pois violaria o guia)
     */
    public function down(): void
    {
        // Não fazemos rollback pois isso violaria as especificações do guia
        // O guia especifica claramente que nomes de instância devem seguir
        // o padrão tenant-{id}-{slug} sem persistência no banco de dados
        
        \Illuminate\Support\Facades\Log::warning('Tentativa de rollback de migration que remove whatsapp_instance_name', [
            'timestamp' => now()->toISOString(),
            'message' => 'Rollback ignorado - violaria especificações do guia Evolution API'
        ]);
    }
};