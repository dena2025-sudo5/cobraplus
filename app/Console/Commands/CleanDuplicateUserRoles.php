<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanDuplicateUserRoles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user-roles:clean-duplicates';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove duplicate entries from user_role table';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Iniciando limpeza de duplicatas na tabela user_role...');
        
        // Encontrar duplicatas
        $duplicates = DB::select("
            SELECT user_id, role_id, team_id, COUNT(*) as count, MIN(id) as keep_id
            FROM user_role 
            GROUP BY user_id, role_id, team_id 
            HAVING COUNT(*) > 1
        ");
        
        if (empty($duplicates)) {
            $this->info('Nenhuma duplicata encontrada.');
            return 0;
        }
        
        $this->info('Encontradas ' . count($duplicates) . ' combinações duplicadas.');
        
        $deletedCount = 0;
        
        foreach ($duplicates as $duplicate) {
            // Deletar todas as entradas exceto a primeira (com menor ID)
            $deleted = DB::table('user_role')
                ->where('user_id', $duplicate->user_id)
                ->where('role_id', $duplicate->role_id)
                ->where('team_id', $duplicate->team_id)
                ->where('id', '>', $duplicate->keep_id)
                ->delete();
                
            $deletedCount += $deleted;
            
            $this->line("Removidas {$deleted} duplicatas para user_id: {$duplicate->user_id}, role_id: {$duplicate->role_id}, team_id: {$duplicate->team_id}");
        }
        
        $this->info("Limpeza concluída! Total de registros duplicados removidos: {$deletedCount}");
        
        return 0;
    }
}
