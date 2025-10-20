<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ClearAllCache extends Command
{
    protected $signature = 'cache:clear-all';
    protected $description = 'Limpa todos os caches do Laravel (config, routes, views, cache)';

    public function handle()
    {
        $this->info('🧹 Limpando todos os caches...');
        
        $this->call('optimize:clear');
        
        $this->info('✅ Todos os caches foram limpos com sucesso!');
        
        return 0;
    }
}
