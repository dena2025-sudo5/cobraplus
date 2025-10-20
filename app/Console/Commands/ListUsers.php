<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;

class ListUsers extends Command
{
    protected $signature = 'users:list';
    protected $description = 'List all users from the database';

    public function handle()
    {
        $users = User::all();

        if ($users->isEmpty()) {
            $this->info('Nenhum usuário encontrado no banco de dados.');
            return;
        }

        $this->info('Usuários encontrados:');
        $this->line('');

        $headers = ['ID', 'Nome', 'Email', 'Telefone', 'Status', 'Email Verificado', 'Criado em'];
        $rows = [];

        foreach ($users as $user) {
            $rows[] = [
                $user->id,
                $user->name,
                $user->email,
                $user->phone ?? 'N/A',
                $user->status ?? 'N/A',
                $user->email_verified_at ? 'Sim' : 'Não',
                $user->created_at->format('d/m/Y H:i:s')
            ];
        }

        $this->table($headers, $rows);
        
        $this->info('Total de usuários: ' . $users->count());
    }
}