<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\CampaignExecution;
use App\Models\CampaignContact;
// ❌ REMOVIDO - Arquitetura antiga
// use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use function now;
use function app;

class ProcessBulkCampaign implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $timeout = 300; // 5 minutos
    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $executionId
    ) {
        $this->onQueue('campaigns');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Buscar a execução pelo ID
        $execution = CampaignExecution::query()->find($this->executionId);
        
        if (!$execution) {
            Log::error('Execução de campanha não encontrada', ['execution_id' => $this->executionId]);
            return;
        }

        Log::info('=== JOB PROCESSAMENTO CAMPANHA INICIADO ===', [
            'execution_id' => $execution->id,
            'team_id' => $execution->team_id,
            'message_type' => $execution->message_type
        ]);

        // Marcar execução como em processamento
        $execution->update([
            'status' => 'executando',
            'started_at' => now()
        ]);

        // Capturar usuário atual antes de autenticar usuário da execução
        $originalUser = \Illuminate\Support\Facades\Auth::user();

        try {
            // 🔐 Autenticar usuário da execução para aplicar bypass de super admin
            $executionUserId = $execution->user_id ?? null;
            if ($executionUserId) {
                $execUser = \App\Models\User::query()->find($executionUserId);
                if ($execUser) {
                    \Illuminate\Support\Facades\Auth::setUser($execUser);
                }
            }
            // 🚀 Nova Arquitetura 10/10 - WhatsAppManager com injeção de dependência
            $team = $execution->team;
            
            if (!$team) {
                throw new \Exception("Team não encontrado para execução: {$execution->id}");
            }
            
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);
            
            // Verificar conexão WhatsApp usando nova arquitetura
            $statusResult = $whatsAppManager->getConnectionStatus();
            $status = $statusResult['state'] ?? $statusResult['status'] ?? 'unknown';
            if (!$statusResult['connected'] || ($status !== 'open' && $status !== 'connected')) {
                Log::error('WhatsApp não está conectado para executar campanha (Nova Arquitetura)', [
                    'execution_id' => $execution->id,
                    'team_id' => $execution->team_id,
                    'status' => $status,
                    'architecture_version' => '10/10'
                ]);
                
                $execution->update([
                    'status' => 'falhou',
                    'finished_at' => now(),
                    'error_message' => 'WhatsApp precisa estar conectado para executar campanhas',
                    'execution_data' => json_encode([
                        'current_contact' => null,
                        'current_message' => 'WhatsApp não está conectado',
                        'last_error' => 'WhatsApp precisa estar conectado para executar campanhas',
                        'processing_step' => 'connection_error'
                    ])
                ]);
                return;
            }
            
            Log::info('WhatsApp conectado, iniciando campanha', [
                'execution_id' => $execution->id,
                'connection_status' => $status
            ]);
            
            // Buscar contatos da execução
            $totalContacts = CampaignContact::query()->where('campaign_execution_id', $execution->id)->count();
            
            if ($totalContacts === 0) {
                Log::warning('Nenhum contato encontrado para a execução', ['execution_id' => $execution->id]);
                $execution->update([
                    'status' => 'executada',
                    'finished_at' => now(),
                    'messages_sent' => 0,
                    'messages_failed' => 0,
                    'progress_percentage' => 100,
                    'execution_data' => json_encode([
                        'current_contact' => null,
                        'current_message' => 'Nenhum contato encontrado',
                        'last_error' => null
                    ])
                ]);
                return;
            }

            $processed = 0;
            $sent = 0;
            $failed = 0;

            Log::info('Iniciando envio de mensagens', [
                'execution_id' => $execution->id,
                'total_contacts' => $totalContacts,
                'message_template' => substr($execution->message_template, 0, 100) . '...'
            ]);

            // Processar contatos um por um para monitoramento em tempo real
            $contacts = CampaignContact::query()
                ->where('campaign_execution_id', $execution->id)
                ->where('status', 'pending')
                ->get();
                
            foreach ($contacts as $contact) {
                try {
                    $processed++;
                    
                    Log::info('Processando contato', [
                        'contact_id' => $contact->id,
                        'name' => $contact->name,
                        'phone' => $contact->phone
                    ]);

                    // Atualizar status para "enviando" e salvar progresso detalhado
                    $contact->update(['status' => 'sending']);
                    
                    // Personalizar mensagem com variáveis
                    $message = $this->personalizeMessage($execution->message_template, $contact);
                    
                    // 🔧 FORMATAÇÃO IGUAL AO TESTE QUE FUNCIONA
                    // Limpar número de telefone (remover caracteres especiais)
                    $phone = preg_replace('/[^0-9]/', '', $contact->phone);
                    
                    // Garantir que tem código do país (igual ao teste)
                    if (!str_starts_with($phone, '55')) {
                        $phone = '55' . $phone;
                    }

                    // Atualizar execução com informações ANTES de enviar
                    $progressPercentage = round(($processed / $totalContacts) * 100);
                    $activityId = 'sending_' . $contact->id . '_' . time() . '_' . microtime(true);
                    $execution->update([
                        'progress_percentage' => $progressPercentage,
                        'execution_data' => json_encode([
                            'current_contact' => [
                                'id' => $contact->id,
                                'name' => $contact->name,
                                'phone' => $contact->phone,
                                'formatted_phone' => $phone
                            ],
                            'current_message' => "📞 Enviando para {$contact->name} ({$contact->phone})",
                            'personalized_message' => $message,
                            'last_error' => null,
                            'processing_step' => 'sending',
                            'processed' => $processed,
                            'total' => $totalContacts,
                            'sent' => $sent,
                            'failed' => $failed,
                            'activity_id' => $activityId,
                            'timestamp' => now()->toISOString()
                        ])
                    ]);
                        
                        // Debug da formatação do telefone
                        Log::info('🔍 DEBUG: Formatação do telefone (método igual ao teste)', [
                            'contact_id' => $contact->id,
                            'telefone_original' => $contact->phone,
                            'telefone_formatado' => $phone,
                            'mensagem_personalizada' => $message
                        ]);
                        
                        // ✅ ESTADO INDIVIDUAL: Mostrar "enviando" antes de cada mensagem
                        $sendingActivityId = 'sending_' . $contact->id . '_' . time() . '_' . microtime(true);
                        $execution->update([
                            'execution_data' => json_encode([
                                'current_contact' => [
                                    'id' => $contact->id,
                                    'name' => $contact->name,
                                    'phone' => $contact->phone,
                                    'formatted_phone' => $phone
                                ],
                                'current_message' => "⏳ Enviando mensagem para {$contact->name} ({$contact->phone})...",
                                'personalized_message' => $message,
                                'last_error' => null,
                                'processing_step' => 'sending_individual',
                                'processed' => $processed,
                                'total' => $totalContacts,
                                'sent' => $sent,
                                'failed' => $failed,
                                'progress_percentage' => round(($processed / $totalContacts) * 100, 2),
                                'activity_id' => $sendingActivityId,
                                'timestamp' => now()->toISOString()
                            ])
                        ]);

                        // Pequeno delay para dar tempo do frontend capturar o estado "enviando"
                        sleep(1);
                        
                        // ✅ CRITICAL: Check quota BEFORE sending (enforced by Architect)
                        $quotaService = app(\App\Services\PlanQuotaService::class);
                        $quotaCheck = $quotaService->checkAndIncrement($team, 'whatsapp', 1);
                        
                        if (!$quotaCheck['success']) {
                            // Quota excedida - PARAR campanha
                            $currentRetryCount = $contact->retry_count ?? 0;
                            
                            $contact->update([
                                'status' => 'failed',
                                'error_message' => 'Limite de mensagens WhatsApp excedido',
                                'technical_error' => $quotaCheck['message'] ?? 'Quota exceeded',
                                'retry_count' => $currentRetryCount + 1,
                                'last_retry_at' => now()
                            ]);
                            $failed++;
                            
                            Log::error('Quota WhatsApp excedida em campanha - PARANDO execução', [
                                'execution_id' => $execution->id,
                                'team_id' => $team->id,
                                'contact_id' => $contact->id,
                                'error' => $quotaCheck['error'],
                                'sent_so_far' => $sent
                            ]);
                            
                            // Atualizar execução com erro de quota
                            $execution->update([
                                'status' => 'falhou',
                                'finished_at' => now(),
                                'messages_sent' => $sent,
                                'messages_failed' => $failed,
                                'error_message' => $quotaCheck['message'] ?? 'Limite de mensagens WhatsApp excedido',
                                'execution_data' => json_encode([
                                    'current_contact' => null,
                                    'current_message' => '❌ Limite de mensagens WhatsApp excedido',
                                    'last_error' => $quotaCheck['message'],
                                    'processing_step' => 'quota_exceeded',
                                    'processed' => $processed,
                                    'total' => $totalContacts,
                                    'sent' => $sent,
                                    'failed' => $failed,
                                    'activity_id' => 'quota_exceeded_' . time(),
                                    'timestamp' => now()->toISOString()
                                ])
                            ]);
                            
                            // PARAR execução da campanha ao primeiro erro de quota
                            break;
                        }
                        
                        // 🚀 Nova Arquitetura 10/10 - WhatsAppManager refatorado
                        $response = null;
                        
                        if ($execution->message_type === 'text') {
                            $response = $whatsAppManager->sendTextMessage($phone, $message);
                        } elseif ($execution->message_type === 'image') {
                            // Envio de imagem usando nova arquitetura
                            $imagePath = $this->resolveMediaPath($execution->media_path);
                            if ($imagePath && file_exists($imagePath)) {
                                $response = $whatsAppManager->sendImage($phone, $imagePath, $message);
                            } else {
                                $response = [
                                    'success' => false,
                                    'message' => 'Arquivo de imagem não encontrado: ' . ($execution->media_path ?? '')
                                ];
                            }
                        } elseif ($execution->message_type === 'document') {
                            // Envio de documento usando nova arquitetura
                            $documentPath = $this->resolveMediaPath($execution->media_path);
                            if ($documentPath && file_exists($documentPath)) {
                                $response = $whatsAppManager->sendDocument($phone, $documentPath, $message);
                            } else {
                                $response = [
                                    'success' => false,
                                    'message' => 'Arquivo de documento não encontrado: ' . ($execution->media_path ?? '')
                                ];
                            }
                        } else {
                            // Tipo de mensagem não suportado
                            Log::warning('Tipo de mensagem não suportado', [
                                'message_type' => $execution->message_type,
                                'execution_id' => $execution->id,
                                'architecture_version' => '10/10'
                            ]);
                            
                            $response = [
                                'success' => false,
                                'message' => 'Tipo de mensagem não suportado: ' . $execution->message_type
                            ];
                        }
                        
                        // Verificar se a mensagem foi enviada com sucesso (Nova Arquitetura 10/10)
                        $success = $response && 
                                  isset($response['success']) && 
                                  $response['success'] === true;
                        
                        if ($success) {
                            // Quota já foi consumida ANTES do envio
                            $contact->update([
                                'status' => 'sent',
                                'sent_at' => now(),
                                'whatsapp_response' => $response
                            ]);
                            $sent++;
                            
                            // Atualizar com sucesso - incluir dados completos para frontend
                            $successActivityId = 'success_' . $contact->id . '_' . time() . '_' . microtime(true);
                            $execution->update([
                                'execution_data' => json_encode([
                                    'current_contact' => [
                                        'id' => $contact->id,
                                        'name' => $contact->name,
                                        'phone' => $contact->phone,
                                        'formatted_phone' => $phone
                                    ],
                                    'current_message' => "✅ Mensagem enviada com sucesso para {$contact->name} ({$contact->phone})",
                                    'personalized_message' => $message,
                                    'last_error' => null,
                                    'processing_step' => 'success',
                                    'processed' => $processed + 1,
                                    'total' => $totalContacts,
                                    'sent' => $sent,
                                    'failed' => $failed,
                                    'progress_percentage' => round((($processed + 1) / $totalContacts) * 100, 2),
                                    'activity_id' => $successActivityId,
                                    'timestamp' => now()->toISOString()
                                ])
                            ]);
                            
                            Log::info('Mensagem enviada com sucesso', [
                                'contact_id' => $contact->id,
                                'phone' => $phone,
                                'response' => $response
                            ]);
                        } else {
                            // 🔧 SISTEMA DE MENSAGENS DE ERRO AMIGÁVEIS
                            $error = $this->translateWhatsAppError($response);
                            $technicalError = $response['error'] ?? $response['message'] ?? 'Erro desconhecido na API WhatsApp';
                            if (isset($response['response']['message'])) {
                                $technicalError = is_array($response['response']['message']) 
                                    ? json_encode($response['response']['message']) 
                                    : $response['response']['message'];
                            }
                            
                            $currentRetryCount = $contact->retry_count ?? 0;
                            $maxRetries = $execution->max_retries ?? 3;
                            
                            $contact->update([
                                'status' => 'failed',
                                'error_message' => $error,
                                'technical_error' => $technicalError,
                                'retry_count' => $currentRetryCount + 1,
                                'last_retry_at' => now()
                            ]);
                            $failed++;
                            
                            Log::info('Retry tracking atualizado', [
                                'contact_id' => $contact->id,
                                'retry_count' => $currentRetryCount + 1,
                                'max_retries' => $maxRetries,
                                'can_retry' => ($currentRetryCount + 1) < $maxRetries
                            ]);
                            
                            // Atualizar com erro - incluir dados completos para frontend
                            $errorActivityId = 'error_' . $contact->id . '_' . time() . '_' . microtime(true);
                            $execution->update([
                                'error_message' => $error,
                                'execution_data' => json_encode([
                                    'current_contact' => [
                                        'id' => $contact->id,
                                        'name' => $contact->name,
                                        'phone' => $contact->phone,
                                        'formatted_phone' => $phone
                                    ],
                                    'current_message' => "❌ {$error} - {$contact->name} ({$contact->phone})",
                                    'personalized_message' => $message,
                                    'last_error' => $error,
                                    'processing_step' => 'error',
                                    'processed' => $processed + 1,
                                    'total' => $totalContacts,
                                    'sent' => $sent,
                                    'failed' => $failed + 1,
                                    'progress_percentage' => round((($processed + 1) / $totalContacts) * 100, 2),
                                    'activity_id' => $errorActivityId,
                                    'timestamp' => now()->toISOString()
                                ])
                            ]);
                            
                            Log::error('Falha ao enviar mensagem', [
                                'contact_id' => $contact->id,
                                'phone' => $phone,
                                'error' => $error,
                                'full_response' => $response
                            ]);
                        }
                        
                    } catch (\Exception $e) {
                        $currentRetryCount = $contact->retry_count ?? 0;
                        $maxRetries = $execution->max_retries ?? 3;
                        
                        $contact->update([
                            'status' => 'failed',
                            'error_message' => $e->getMessage(),
                            'retry_count' => $currentRetryCount + 1,
                            'last_retry_at' => now()
                        ]);
                        $failed++;
                        
                        Log::info('Retry tracking atualizado (exceção)', [
                            'contact_id' => $contact->id,
                            'retry_count' => $currentRetryCount + 1,
                            'max_retries' => $maxRetries,
                            'can_retry' => ($currentRetryCount + 1) < $maxRetries
                        ]);
                        
                        // Atualizar com exceção - incluir dados completos para frontend
                        $exceptionActivityId = 'exception_' . $contact->id . '_' . time() . '_' . microtime(true);
                        $execution->update([
                            'error_message' => $e->getMessage(),
                            'execution_data' => json_encode([
                                'current_contact' => [
                                    'id' => $contact->id,
                                    'name' => $contact->name,
                                    'phone' => $contact->phone,
                                    'formatted_phone' => $contact->phone
                                ],
                                'current_message' => "💥 Exceção ao processar {$contact->name} ({$contact->phone})",
                                'personalized_message' => isset($message) ? $message : '',
                                'last_error' => $e->getMessage(),
                                'processing_step' => 'exception',
                                'processed' => $processed + 1,
                                'total' => $totalContacts,
                                'sent' => $sent,
                                'failed' => $failed + 1,
                                'progress_percentage' => round((($processed + 1) / $totalContacts) * 100, 2),
                                'activity_id' => $exceptionActivityId,
                                'timestamp' => now()->toISOString()
                            ])
                        ]);
                        
                        Log::error('Exceção ao processar contato da campanha', [
                            'contact_id' => $contact->id,
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString()
                        ]);
                    }
                    
                    $processed++;
                    
                    // Atualizar progresso na execução após cada contato
                    $execution->update([
                        'messages_sent' => $sent,
                        'messages_failed' => $failed,
                        'success_count' => $sent,
                        'failed_count' => $failed,
                        'pending_count' => $totalContacts - $processed,
                        'progress_percentage' => round(($processed / $totalContacts) * 100, 2)
                    ]);
                    
                    // Delay entre mensagens conforme configuração (5-10 segundos padrão)
                    if ($processed < $totalContacts) {
                        $delaySeconds = $execution->delay_between_messages > 0 ? $execution->delay_between_messages : 7;
                        Log::info("Aplicando delay de {$delaySeconds} segundos antes da próxima mensagem");
                        sleep($delaySeconds);
                    }
                }

            // Finalizar execução
            $finalStatus = $failed === 0 ? 'executada' : ($sent > 0 ? 'executada' : 'falhou');
            $completedActivityId = 'completed_' . $execution->id . '_' . time() . '_' . microtime(true);
            
            $execution->update([
                'status' => $finalStatus,
                'messages_sent' => $sent,
                'messages_failed' => $failed,
                'success_count' => $sent,
                'failed_count' => $failed,
                'pending_count' => 0,
                'progress_percentage' => 100,
                'finished_at' => now(),
                'execution_data' => json_encode([
                    'current_contact' => null,
                    'current_message' => $finalStatus === 'executada' 
                        ? "🎉 Campanha finalizada! {$sent} enviadas, {$failed} falharam"
                        : "⚠️ Campanha finalizada com erros: {$sent} enviadas, {$failed} falharam",
                    'personalized_message' => null,
                    'last_error' => null,
                    'processing_step' => 'completed',
                    'processed' => $processed,
                    'total' => $totalContacts,
                    'sent' => $sent,
                    'failed' => $failed,
                    // ✅ CRÍTICO: activity_id único para detecção do final da campanha
                    'activity_id' => $completedActivityId,
                    'timestamp' => now()->toISOString(),
                    'summary' => [
                        'total_processed' => $processed,
                        'sent' => $sent,
                        'failed' => $failed,
                        'success_rate' => $processed > 0 ? round(($sent / $processed) * 100, 2) : 0
                    ]
                ])
            ]);

            Log::info('=== CAMPANHA EM MASSA CONCLUÍDA ===', [
                'execution_id' => $execution->id,
                'total_processed' => $processed,
                'sent' => $sent,
                'failed' => $failed,
                'success_rate' => $totalContacts > 0 ? round(($sent / $totalContacts) * 100, 2) : 0,
                'final_status' => $finalStatus
            ]);

        } catch (\Exception $e) {
            Log::error('Erro crítico no processamento da campanha', [
                'execution_id' => $execution->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            $execution->update([
                'status' => 'falhou',
                'error_message' => $e->getMessage(),
                'finished_at' => now()
            ]);
        } finally {
            // Restaurar/limpar contexto de autenticação após processamento
            if ($originalUser) {
                \Illuminate\Support\Facades\Auth::setUser($originalUser);
            } else {
                \Illuminate\Support\Facades\Auth::logout();
            }
        }
    }

    /**
     * Personaliza a mensagem substituindo variáveis
     */
    private function personalizeMessage(string $template, CampaignContact $contact): string
    {
        $variables = $contact->variables ?? [];
        
        $replacements = [
            '{{nome}}' => $contact->name,
            '{{telefone}}' => $contact->phone,
            '{{data}}' => now()->format('d/m/Y'),
            '{{hora}}' => now()->format('H:i'),
        ];

        // Adicionar variáveis customizadas se existirem
        foreach ($variables as $key => $value) {
            $replacements["{{" . $key . "}}"] = $value;
        }

        // Se o contato tem um customer associado, adicionar dados do cliente
        if ($contact->customer) {
            $replacements['{{empresa}}'] = $contact->customer->company_name ?? $contact->customer->name;
            $replacements['{{email}}'] = $contact->customer->email ?? '';
        }

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        $execution = CampaignExecution::query()->find($this->executionId);
        
        if ($execution) {
            Log::error('=== JOB DE CAMPANHA EM MASSA FALHOU ===', [
                'execution_id' => $execution->id,
                'error' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString()
            ]);

            $execution->update([
                'status' => 'falhou',
                'error_message' => $exception->getMessage(),
                'finished_at' => now()
            ]);
        }
    }

    /**
     * 🔧 VOCABULÁRIO DE ERROS AMIGÁVEIS
     * Traduz erros técnicos da Evolution API para mensagens compreensíveis
     */
    private function translateWhatsAppError($response)
    {
        // 1. Extrair informações do erro
        $errorMessage = $response['error'] ?? $response['message'] ?? '';
        $statusCode = $response['status'] ?? 0;
        $responseData = $response['response'] ?? [];
        
        // 2. Analisar estrutura da resposta para diferentes tipos de erro
        if (isset($responseData['message']) && is_array($responseData['message'])) {
            $messages = $responseData['message'];
            
            // Erro: Número não existe no WhatsApp
            if (isset($messages[0]['exists']) && $messages[0]['exists'] === false) {
                return "Número não possui WhatsApp ativo";
            }
            
            // Erro: Número inválido
            if (isset($messages[0]['number'])) {
                $number = $messages[0]['number'];
                if (!$messages[0]['exists']) {
                    return "Número {$number} não encontrado no WhatsApp";
                }
            }
        }
        
        // 3. Erros por código HTTP
        switch ($statusCode) {
            case 400:
                if (strpos($errorMessage, 'exists') !== false || strpos($errorMessage, 'not found') !== false) {
                    return "Número não possui WhatsApp";
                }
                if (strpos($errorMessage, 'invalid') !== false) {
                    return "Número de telefone inválido";
                }
                return "Erro na requisição - dados inválidos";
                
            case 401:
                return "Não autorizado - verifique API Key";
                
            case 403:
                return "Acesso negado - permissões insuficientes";
                
            case 404:
                return "Instância WhatsApp não encontrada";
                
            case 429:
                return "Muitas mensagens - aguarde alguns minutos";
                
            case 500:
                return "Erro no servidor WhatsApp - tente novamente";
                
            case 503:
                return "Serviço WhatsApp temporariamente indisponível";
        }
        
        // 4. Erros por palavras-chave na mensagem
        $errorLower = strtolower($errorMessage);
        
        if (strpos($errorLower, 'timeout') !== false) {
            return "Timeout - WhatsApp não respondeu a tempo";
        }
        
        if (strpos($errorLower, 'blocked') !== false) {
            return "Número bloqueado ou conta suspensa";
        }
        
        if (strpos($errorLower, 'rate limit') !== false) {
            return "Limite de mensagens excedido - aguarde";
        }
        
        if (strpos($errorLower, 'connection') !== false) {
            return "Problema de conexão com WhatsApp";
        }
        
        if (strpos($errorLower, 'not registered') !== false) {
            return "Número não registrado no WhatsApp";
        }
        
        if (strpos($errorLower, 'media') !== false) {
            return "Erro no arquivo de mídia enviado";
        }
        
        if (strpos($errorLower, 'message too long') !== false) {
            return "Mensagem muito longa - reduza o tamanho";
        }
        
        // 5. Fallback para erro genérico mais amigável
        if (!empty($errorMessage)) {
            return "Falha no envio - {$errorMessage}";
        }
        
        return "Erro desconhecido no WhatsApp";
    }

    /**
     * Resolve o caminho de mídia salvo no storage para caminho absoluto do sistema
     */
    private function resolveMediaPath(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        // Se já for caminho absoluto, retorna como está
        if ($this->isAbsolutePath($path)) {
            return $path;
        }

        // Primeiro tenta o caminho físico no storage/app/public
        $storagePath = storage_path('app/public/' . ltrim($path, '/'));
        if (file_exists($storagePath)) {
            return $storagePath;
        }

        // Fallback: tenta via symlink public/storage (se existir)
        $publicStoragePath = public_path('storage/' . ltrim($path, '/'));
        return $publicStoragePath;
    }

    /**
     * Verifica se um caminho é absoluto considerando Windows e Unix
     */
    private function isAbsolutePath(string $path): bool
    {
        // Windows: C:\ ou \\server\share
        if (DIRECTORY_SEPARATOR === '\\') {
            return (preg_match('/^[A-Za-z]:\\\\/', $path) === 1) || (substr($path, 0, 2) === '\\\\');
        }
        // Unix
        return substr($path, 0, 1) === '/';
    }
}