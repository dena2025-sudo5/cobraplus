<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class TestEmailVerification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'email:test-verification {email?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Testa o envio de email de verificação';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        
        if ($email) {
            $user = User::where('email', $email)->first();
            if (!$user) {
                $this->error("Usuário com email {$email} não encontrado.");
                return 1;
            }
        } else {
            $user = User::first();
            if (!$user) {
                $this->error('Nenhum usuário encontrado no sistema.');
                return 1;
            }
        }
        
        $this->info("Testando verificação de email para: {$user->email}");
        $this->info("Team ID: {$user->current_team_id}");
        
        // Marcar email como não verificado
        $user->email_verified_at = null;
        $user->save();
        
        try {
            // Enviar notificação de verificação
            $user->sendEmailVerificationNotification();
            $this->info('✅ Email de verificação enviado com sucesso!');
            
        } catch (\Exception $e) {
            $this->error('❌ Erro ao enviar email de verificação:');
            $this->error($e->getMessage());
            return 1;
        }
        
        return 0;
    }
}