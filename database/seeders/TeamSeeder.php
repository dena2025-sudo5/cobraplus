<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TeamSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Criar equipe demo
        $team = Team::create([
            'name' => 'CobraPLus Demo',
            'slug' => 'cobraplus-demo',
            'document' => '12.345.678/0001-90',
            'email' => 'contato@cobraplus.com',
            'phone' => '(11) 99999-9999',
            'address' => [
                'street' => 'Rua das Empresas, 123',
                'city' => 'São Paulo',
                'state' => 'SP',
                'zipcode' => '01234-567',
                'country' => 'Brasil'
            ],
            'status' => 'active',
            'settings' => [
                'theme' => 'light',
                'currency' => 'BRL',
                'timezone' => 'America/Sao_Paulo',
                'language' => 'pt-BR'
            ],
            'trial_ends_at' => now()->addDays(30),
        ]);

        // Criar usuário administrador
        $admin = User::create([
            'name' => 'Administrador',
            'email' => 'admin@cobraplus.com',
            'password' => Hash::make('123456789'),
            'phone' => '(11) 99999-9999',
            'status' => 'active',
            'current_team_id' => $team->id,
            'email_verified_at' => now(),
        ]);

        // Verificar se existe role de Super Admin e atribuir, senão usar admin comum
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        
        if ($superAdminRole) {
            // Atribuir role de Super Admin ao primeiro usuário
            $admin->assignRole($superAdminRole, $team);
            echo "✅ Usuário {$admin->name} promovido a Super Administrador!\n";
        } else {
            // Fallback para role de admin comum se Super Admin não existir
            $adminRole = Role::where('slug', 'admin')->first();
            $admin->assignRole($adminRole, $team);
            echo "⚠️ Role Super Admin não encontrada, usando role Admin comum\n";
        }

        // Criar usuário vendedor
        $seller = User::create([
            'name' => 'Vendedor Demo',
            'email' => 'vendedor@cobraplus.com',
            'password' => Hash::make('123456789'),
            'phone' => '(11) 88888-8888',
            'status' => 'active',
            'current_team_id' => $team->id,
            'email_verified_at' => now(),
        ]);

        // Atribuir role de vendedor ao usuário na equipe
        $sellerRole = Role::where('slug', 'seller')->first();
        $seller->assignRole($sellerRole, $team);
    }
}
