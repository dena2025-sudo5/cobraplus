<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FilterWhatsAppConfigMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Verificar se o usuário está autenticado
        if (!auth()->check()) {
            return $next($request);
        }

        $user = auth()->user();
        
        // Verificar se o usuário é Super Admin
        $isSuperAdmin = $user->hasRole('super-admin');
        
        // Se for Super Admin, permitir acesso total
        if ($isSuperAdmin) {
            return $next($request);
        }
        
        // Para tenants, filtrar configurações de WhatsApp
        $isTenant = $user->hasRole('admin');
        
        if ($isTenant) {
            // Verificar se é uma requisição POST/PUT para configurações
            if (in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {
                // Remover configurações de WhatsApp dos dados enviados
                $filteredData = $request->all();
                
                // Lista de configurações de WhatsApp que devem ser filtradas
                $whatsappConfigs = [
                    'whatsapp_api_url',
                    'whatsapp_api_key',
                    'whatsapp_instance_name',
                    'whatsapp_webhook_url',
                    'whatsapp_enabled',
                    'evolution_api_url',
                    'evolution_api_key',
                    'evolution_instance_name'
                ];
                
                foreach ($whatsappConfigs as $config) {
                    if (isset($filteredData[$config])) {
                        unset($filteredData[$config]);
                        \Log::info('FilterWhatsAppConfig: Removida configuração WhatsApp para tenant', [
                            'user_id' => $user->id,
                            'config_removed' => $config
                        ]);
                    }
                }
                
                // Substituir os dados da requisição
                $request->replace($filteredData);
                
                if (count($filteredData) !== count($request->all())) {
                    \Log::warning('FilterWhatsAppConfig: Tentativa de tenant modificar configurações WhatsApp bloqueada', [
                        'user_id' => $user->id,
                        'user_email' => $user->email,
                        'original_data_count' => count($request->all()),
                        'filtered_data_count' => count($filteredData)
                    ]);
                }
            }
        }

        return $next($request);
    }
}