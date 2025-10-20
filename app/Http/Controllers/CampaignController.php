<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CampaignExecution;
use App\Models\CampaignContact;
use App\Models\CampaignMessage;
use App\Models\Customer;
use App\Models\SystemConfiguration;
use App\Jobs\ProcessBulkCampaign;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CampaignController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $teamId = auth()->user()->currentTeam->id;

        // Campanhas tradicionais (não usadas no momento)
        $campaigns = Campaign::where('team_id', $teamId)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // 🔧 EXECUÇÕES EM MASSA (o que o usuário realmente usa)
        $executions = CampaignExecution::where('team_id', $teamId)
            ->orderBy('created_at', 'desc')
            ->paginate(10, ['*'], 'executions_page');

        // Estatísticas básicas
        $stats = [
            'total_campaigns' => Campaign::where('team_id', $teamId)->count(),
            'active_campaigns' => Campaign::where('team_id', $teamId)->where('status', 'ativa')->count(),
            'total_executions' => CampaignExecution::where('team_id', $teamId)->count(),
            'messages_sent' => CampaignContact::where('team_id', $teamId)->where('status', 'sent')->count(),
            'success_rate' => $this->calculateSuccessRate($teamId)
        ];

        return Inertia::render('Campaigns/Index', [
            'campaigns' => $campaigns,
            'executions' => $executions, // 🔧 ADICIONAR EXECUÇÕES  
            'stats' => $stats
        ]);
    }

    /**
     * Calcular taxa de sucesso das execuções
     */
    private function calculateSuccessRate($teamId)
    {
        $totalContacts = CampaignContact::where('team_id', $teamId)->count();
        if ($totalContacts === 0) return 0;
        
        $sentContacts = CampaignContact::where('team_id', $teamId)->where('status', 'sent')->count();
        return round(($sentContacts / $totalContacts) * 100, 1);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $teamId = auth()->user()->currentTeam->id;
        $companyName = SystemConfiguration::get('company_name', 'CobraPLus', $teamId);

        // Carregar templates de notificações disponíveis para reutilização
        $notificationTemplates = \App\Models\NotificationRule::where('team_id', $teamId)
            ->select(['id', 'name', 'message_template', 'template_category', 'template_description', 'trigger_type', 'days_offset'])
            ->orderBy('template_category')
            ->orderBy('sort_order')
            ->get()
            ->map(function($template) {
                return [
                    'id' => $template->id,
                    'name' => $template->name,
                    'message' => $template->message_template,
                    'category' => $template->template_category,
                    'description' => $template->template_description ?? '',
                    'trigger_info' => $this->getTriggerDescription($template->trigger_type, $template->days_offset)
                ];
            });

        return Inertia::render('Campaigns/Create', [
            'company_name' => $companyName,
            'notification_templates' => $notificationTemplates
        ]);
    }

    /**
     * Gerar descrição do gatilho para templates
     */
    private function getTriggerDescription($triggerType, $daysOffset)
    {
        return match($triggerType) {
            'before_due' => $daysOffset . ' dias antes do vencimento',
            'on_due' => 'No dia do vencimento',
            'after_due' => $daysOffset . ' dias após o vencimento',
            default => 'Não definido'
        };
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(\App\Http\Requests\CampaignStoreRequest $request)
    {
        try {
            $teamId = auth()->user()->currentTeam->id;
            $userId = auth()->id();
            
            Log::info('[Campaign Store] Criando nova campanha', [
                'team_id' => $teamId,
                'user_id' => $userId,
                'data' => $request->validated()
            ]);
            
            DB::beginTransaction();
            
            $campaign = Campaign::create([
                'team_id' => $teamId,
                'name' => $request->input('name'),
                'description' => $request->input('description'),
                'type' => $request->input('campaign_type'),
                'trigger_type' => $request->input('trigger_type'),
                'trigger_days' => $request->input('trigger_days'),
                'trigger_time' => $request->input('trigger_time'),
                'max_attempts' => $request->input('max_attempts'),
                'interval_hours' => $request->input('interval_hours'),
                'is_active' => (bool) $request->input('active', false),
                'status' => $request->input('active', false) ? 'ativa' : 'inativa'
            ]);
            
            foreach ($request->input('templates') as $templateData) {
                $attempt = $templateData['attempt_number'];
                $campaign->templates()->create([
                    'team_id' => $teamId,
                    'name' => "Tentativa #{$attempt}",
                    'attempt_number' => $attempt,
                    'message_type' => $templateData['message_type'],
                    'message' => $templateData['message_content'],
                    'media_url' => $templateData['media_path'] ?? null,
                ]);
            }
            
            DB::commit();
            
            Log::info('[Campaign Store] Campanha criada com sucesso', [
                'campaign_id' => $campaign->id,
                'templates_count' => $campaign->templates()->count()
            ]);
            
            return redirect()->route('campaigns.index')
                ->with('success', 'Campanha criada com sucesso');
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('[Campaign Store] Erro ao criar campanha', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->withErrors([
                'general' => 'Erro ao criar campanha: ' . $e->getMessage()
            ])->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Campaign $campaign): InertiaResponse
    {
        return Inertia::render('Campaigns/Show', [
            'campaign' => $campaign
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Campaign $campaign): InertiaResponse
    {
        return Inertia::render('Campaigns/Edit', [
            'campaign' => $campaign->load('templates')
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(\App\Http\Requests\CampaignUpdateRequest $request, Campaign $campaign)
    {
        try {
            $teamId = auth()->user()->currentTeam->id;
            
            if ($campaign->team_id !== $teamId) {
                return redirect()->route('campaigns.index')
                    ->with('error', 'Campanha não encontrada ou acesso negado');
            }
            
            Log::info('[Campaign Update] Atualizando campanha', [
                'campaign_id' => $campaign->id,
                'team_id' => $teamId,
                'data' => $request->validated()
            ]);
            
            DB::beginTransaction();
            
            $campaign->update([
                'name' => $request->input('name', $campaign->name),
                'description' => $request->input('description', $campaign->description),
                'type' => $request->input('campaign_type', $campaign->type),
                'trigger_type' => $request->input('trigger_type', $campaign->trigger_type),
                'trigger_days' => $request->input('trigger_days', $campaign->trigger_days),
                'trigger_time' => $request->input('trigger_time', $campaign->trigger_time),
                'max_attempts' => $request->input('max_attempts', $campaign->max_attempts),
                'interval_hours' => $request->input('interval_hours', $campaign->interval_hours),
                'is_active' => $request->input('active', $campaign->is_active),
                'status' => $request->input('active', $campaign->is_active) ? 'ativa' : 'inativa'
            ]);
            
            if ($request->has('templates')) {
                foreach ($request->input('templates') as $templateData) {
                    if (!empty($templateData['_delete']) && !empty($templateData['id'])) {
                        $campaign->templates()->where('id', $templateData['id'])->delete();
                    } elseif (!empty($templateData['id'])) {
                        $attempt = $templateData['attempt_number'];
                        $campaign->templates()->where('id', $templateData['id'])->update([
                            'name' => "Tentativa #{$attempt}",
                            'attempt_number' => $attempt,
                            'message_type' => $templateData['message_type'],
                            'message' => $templateData['message_content'],
                            'media_url' => $templateData['media_path'] ?? null,
                        ]);
                    } else {
                        $attempt = $templateData['attempt_number'];
                        $campaign->templates()->create([
                            'team_id' => $teamId,
                            'name' => "Tentativa #{$attempt}",
                            'attempt_number' => $attempt,
                            'message_type' => $templateData['message_type'],
                            'message' => $templateData['message_content'],
                            'media_url' => $templateData['media_path'] ?? null,
                        ]);
                    }
                }
            }
            
            DB::commit();
            
            Log::info('[Campaign Update] Campanha atualizada com sucesso', [
                'campaign_id' => $campaign->id
            ]);
            
            return redirect()->route('campaigns.index')
                ->with('success', 'Campanha atualizada com sucesso');
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('[Campaign Update] Erro ao atualizar campanha', [
                'campaign_id' => $campaign->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->withErrors([
                'general' => 'Erro ao atualizar campanha: ' . $e->getMessage()
            ])->withInput();
        }
    }

    /**
     * 🗑️ DELETE CAMPANHA INDIVIDUAL
     * Remove uma campanha automatizada específica e todos os dados relacionados
     */
    public function destroy(Campaign $campaign)
    {
        try {
            $teamId = auth()->user()->currentTeam->id;
            
            // Verificar se a campanha pertence à equipe
            if ($campaign->team_id !== $teamId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Campanha não encontrada ou acesso negado'
                ], 403);
            }
            
            DB::transaction(function () use ($campaign) {
                // Buscar todos os templates relacionados
                $templateIds = $campaign->templates()->pluck('id');
                
                // Buscar todas as execuções relacionadas
                $executionIds = CampaignExecution::where('campaign_id', $campaign->id)->pluck('id');
                
                // Deletar todos os contatos relacionados às execuções
                if ($executionIds->isNotEmpty()) {
                    CampaignContact::whereIn('campaign_execution_id', $executionIds)->delete();
                    CampaignMessage::whereIn('campaign_execution_id', $executionIds)->delete();
                }
                
                // Deletar todas as execuções relacionadas
                CampaignExecution::where('campaign_id', $campaign->id)->delete();
                
                // Deletar todos os templates relacionados
                $campaign->templates()->delete();
                
                // Deletar a campanha
                $campaign->delete();
            });
            
            Log::info('Campanha automatizada deletada com sucesso', [
                'campaign_id' => $campaign->id,
                'campaign_name' => $campaign->name,
                'user_id' => auth()->id(),
                'team_id' => $teamId
            ]);
            
            return response()->json([
                'success' => true,
                'message' => "Campanha '{$campaign->name}' apagada com sucesso"
            ]);
            
        } catch (\Exception $e) {
            Log::error('Erro ao deletar campanha automatizada', [
                'campaign_id' => $campaign->id,
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'team_id' => $teamId
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao apagar campanha: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Página para criar campanha em massa
     */
    public function createBulk(): InertiaResponse
    {
        $teamId = auth()->user()->currentTeam->id;
        $companyName = SystemConfiguration::get('company_name', 'CobraPLus', $teamId);
        
        return Inertia::render('Campaigns/CreateBulk', [
            'company_name' => $companyName
        ]);
    }

    /**
     * Buscar clientes para campanha (usado pela rota campaigns.customers.search)
     */
    public function getCustomersForCampaign(Request $request): JsonResponse
    {
        Log::info('=== BUSCAR CLIENTES PARA CAMPANHA ===', [
            'user_id' => auth()->id(),
            'team_id' => auth()->user()->currentTeam->id,
            'request_params' => $request->all()
        ]);

        try {
            $teamId = auth()->user()->currentTeam->id;
            $search = $request->get('search', '');
            $status = $request->get('status');
            $orderBy = $request->get('order_by', 'name');
            $allowedOrderBy = ['name', 'created_at', 'phone'];
            if (!in_array($orderBy, $allowedOrderBy)) {
                $orderBy = 'name';
            }

            $query = Customer::where('team_id', $teamId);

            // Aplicar filtro de busca
            if (!empty($search)) {
                $query->where(function($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('phone', 'LIKE', "%{$search}%")
                      ->orWhere('email', 'LIKE', "%{$search}%");
                });
            }

            // Aplicar filtro de status (active/inactive)
            if (in_array($status, ['active', 'inactive'])) {
                $query->where('status', $status);
            }

            $customers = $query->select(['id', 'name', 'phone', 'email', 'status'])
                ->orderBy($orderBy)
                ->paginate(50);

            Log::info('Clientes encontrados', ['total' => $customers->total()]);

            return response()->json([
                'success' => true,
                'data' => $customers
            ]);

        } catch (\Exception $e) {
            Log::error('Erro ao buscar clientes para campanha', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao buscar clientes: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Executar campanha em massa - MÉTODO PRINCIPAL
     */
    public function executeBulkCampaign(Request $request): JsonResponse
    {
        Log::info('=== EXECUTAR CAMPANHA EM MASSA ===', [
            'user_id' => auth()->id(),
            'team_id' => auth()->user()->currentTeam->id,
            'request_data' => $request->all()
        ]);

        try {
            $teamId = auth()->user()->currentTeam->id;
            $userId = auth()->id();

            // Validação
            $validated = $request->validate([
                'campaign_name' => 'required|string|max:255',
                'schedule_type' => 'required|in:immediate,scheduled',
                'scheduled_at' => 'nullable|required_if:schedule_type,scheduled|date|after:now',
                'message_type' => 'required|in:text,image,document',
                'message_template' => 'required|string|max:2000',
                'selected_customers' => 'nullable|string',
                'manual_numbers' => 'nullable|string', // 🔧 NÚMEROS MANUAIS
                'csv_contacts' => 'nullable|string',
                'delay_between_messages' => 'required|integer|min:1|max:60',
                'max_retries' => 'required|integer|min:1|max:5',
                'uploaded_file' => 'nullable|file|max:10240'
            ]);

            Log::info('Validação concluída', ['validated_keys' => array_keys($validated)]);

            DB::beginTransaction();

            // Processar destinatários
            $selectedCustomers = json_decode($validated['selected_customers'] ?? '[]', true) ?: [];
            $manualNumbers = json_decode($validated['manual_numbers'] ?? '[]', true) ?: []; // 🔧 NÚMEROS MANUAIS
            $csvContacts = json_decode($validated['csv_contacts'] ?? '[]', true) ?: [];

            Log::info('Destinatários processados', [
                'selected_customers_count' => count($selectedCustomers),
                'manual_numbers_count' => count($manualNumbers),
                'csv_contacts_count' => count($csvContacts)
            ]);

            if (empty($selectedCustomers) && empty($manualNumbers) && empty($csvContacts)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Selecione pelo menos um destinatário'
                ], 400);
            }

            // Salvar arquivo se enviado
            $mediaPath = null;
            if ($request->hasFile('uploaded_file')) {
                $file = $request->file('uploaded_file');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $mediaPath = $file->storeAs('campaign_media', $fileName, 'public');
                Log::info('Arquivo salvo', ['path' => $mediaPath]);
            }

            // Criar execução da campanha
            $execution = CampaignExecution::create([
                'team_id' => $teamId,
                'user_id' => $userId,
                'campaign_name' => $validated['campaign_name'],
                'message_type' => $validated['message_type'],
                'message_template' => $validated['message_template'],
                'media_path' => $mediaPath,
                'scheduled_at' => $validated['schedule_type'] === 'scheduled' ? $validated['scheduled_at'] : now(),
                'status' => 'agendada',
                'execution_type' => 'bulk',
                'total_contacts' => count($selectedCustomers) + count($manualNumbers) + count($csvContacts),
                'delay_between_messages' => $validated['delay_between_messages'],
                'max_retries' => $validated['max_retries'],
                'progress_percentage' => 0,
                'messages_sent' => 0,
                'messages_failed' => 0,
                'total_messages' => count($selectedCustomers) + count($manualNumbers) + count($csvContacts),
                'pending_count' => count($selectedCustomers) + count($manualNumbers) + count($csvContacts),
                'success_count' => 0,
                'failed_count' => 0
            ]);

            Log::info('Execução criada', ['execution_id' => $execution->id]);

            // Criar contatos da campanha
            $contacts = [];
            
            // Adicionar clientes selecionados
            foreach ($selectedCustomers as $customer) {
                $contacts[] = [
                    'team_id' => $teamId,
                    'campaign_execution_id' => $execution->id,
                    'customer_id' => $customer['id'] ?? null,
                    'name' => $customer['name'],
                    'phone' => $customer['phone'],
                    'variables' => json_encode($customer),
                    'source' => 'customers',
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }

            // 🔧 Adicionar números manuais
            foreach ($manualNumbers as $manualContact) {
                $contacts[] = [
                    'team_id' => $teamId,
                    'campaign_execution_id' => $execution->id,
                    'customer_id' => null,
                    'name' => $manualContact['name'] ?? 'Contato Manual',
                    'phone' => $manualContact['phone'] ?? $manualContact['clean'],
                    'variables' => json_encode([
                        'nome' => $manualContact['name'] ?? 'Contato Manual',
                        'telefone' => $manualContact['formatted'] ?? $manualContact['phone'] ?? $manualContact['clean'],
                        'empresa' => '',
                        'email' => ''
                    ]),
                    'source' => 'manual_input',
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }

            // Adicionar contatos do CSV
            foreach ($csvContacts as $contact) {
                $contacts[] = [
                    'team_id' => $teamId,
                    'campaign_execution_id' => $execution->id,
                    'customer_id' => null,
                    'name' => $contact['name'],
                    'phone' => $contact['phone'],
                    'variables' => json_encode($contact),
                    'source' => 'csv_import',
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }

            // Inserir contatos em lote
            if (!empty($contacts)) {
                DB::table('campaign_contacts')->insert($contacts);
                Log::info('Contatos criados', ['total' => count($contacts)]);
            }

            // Dispatch do job
            if ($validated['schedule_type'] === 'immediate') {
                Log::info('Despachando job de processamento', ['execution_id' => $execution->id]);
                ProcessBulkCampaign::dispatch($execution->id);
            }

            DB::commit();

            Log::info('=== CAMPANHA CRIADA COM SUCESSO ===', [
                'execution_id' => $execution->id,
                'total_contacts' => count($contacts)
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Campanha criada com sucesso!',
                'execution_id' => $execution->id,
                'total_contacts' => count($contacts)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('=== ERRO AO EXECUTAR CAMPANHA ===', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao executar campanha: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obter status da execução (para página de status)
     */
    public function getExecutionStatus(CampaignExecution $execution)
    {
        try {
            $teamId = auth()->user()->currentTeam->id;
            
            // Verificar se a execução pertence à equipe
            if ($execution->team_id !== $teamId) {
                abort(403, 'Acesso negado');
            }

            $contacts = CampaignContact::where('campaign_execution_id', $execution->id)->get();
            
            $stats = [
                'total' => $contacts->count(),
                'pending' => $contacts->where('status', 'pending')->count(),
                'sent' => $contacts->where('status', 'sent')->count(),
                'failed' => $contacts->where('status', 'failed')->count()
            ];

            return Inertia::render('Campaigns/ExecutionStatus', [
                'execution' => $execution,
                'contacts' => $contacts,
                'stats' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Erro ao obter status da execução', [
                'execution_id' => $execution->id,
                'error' => $e->getMessage()
            ]);

            return Inertia::render('Error', [
                'status' => 500,
                'message' => 'Erro ao obter status: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * API: Obter status detalhado da execução em tempo real
     */
    public function getExecutionStatusApi($executionId): JsonResponse
    {
        try {
            $teamId = auth()->user()->currentTeam->id;
            
            $execution = CampaignExecution::query()
                ->where('id', $executionId)
                ->where('team_id', $teamId)
                ->first();

            if (!$execution) {
                return response()->json(['error' => 'Execução não encontrada'], 404);
            }

            // Decodificar execution_data para obter detalhes do progresso
            $executionData = $execution->execution_data ? json_decode($execution->execution_data, true) : null;

            // Usar dados do execution_data se disponíveis, senão dados da execução
            $sent = $executionData['sent'] ?? $execution->messages_sent ?? 0;
            $failed = $executionData['failed'] ?? $execution->messages_failed ?? 0;
            $processed = $executionData['processed'] ?? ($sent + $failed);
            $total = $executionData['total'] ?? $execution->total_contacts ?? 0;
            $progressPercentage = $executionData['progress_percentage'] ?? $execution->progress_percentage ?? 0;

            return response()->json([
                'id' => $execution->id,
                'status' => $execution->status,
                'progress_percentage' => $progressPercentage,
                'messages_sent' => $sent,
                'messages_failed' => $failed,
                'total_contacts' => $total,
                'started_at' => $execution->started_at?->toISOString(),
                'finished_at' => $execution->finished_at?->toISOString(),
                // Detalhes em tempo real (campos essenciais para o frontend)
                'current_contact' => $executionData['current_contact'] ?? null,
                'current_message' => $executionData['current_message'] ?? 'Preparando campanha...',
                'personalized_message' => $executionData['personalized_message'] ?? null,
                'last_error' => $executionData['last_error'] ?? null,
                'processing_step' => $executionData['processing_step'] ?? 'preparing',
                // Campos para o sistema de monitoramento individual
                'processed' => $processed,
                'total' => $total,
                'sent' => $sent,
                'failed' => $failed,
                'timestamp' => $executionData['timestamp'] ?? $execution->updated_at?->toISOString(),
                // ✅ CAMPO CRÍTICO: activity_id para detecção de mudanças
                'activity_id' => $executionData['activity_id'] ?? null,
                // Resumo final quando campanha completa
                'summary' => $execution->status === 'executada' ? [
                    'total_processed' => $total,
                    'sent' => $sent,
                    'failed' => $failed,
                    'success_rate' => $total > 0 ? round(($sent / $total) * 100, 2) : 0
                ] : ($executionData['summary'] ?? null),
                // Timestamps para debugging
                'updated_at' => $execution->updated_at?->toISOString(),
            ]);

        } catch (\Exception $e) {
            Log::error('Erro ao obter status da execução via API', [
                'execution_id' => $executionId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Erro interno do servidor',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * 🗑️ APAGAR EXECUÇÃO INDIVIDUAL
     * Remove uma execução específica e todos os dados relacionados
     */
    public function deleteExecution($executionId)
    {
        try {
            $teamId = auth()->user()->currentTeam->id;
            
            // Encontrar a execução
            $execution = CampaignExecution::where('id', $executionId)
                ->where('team_id', $teamId)
                ->first();
                
            if (!$execution) {
                return response()->json([
                    'success' => false,
                    'message' => 'Execução não encontrada'
                ], 404);
            }
            
            DB::transaction(function () use ($execution) {
                // Deletar contatos relacionados
                CampaignContact::where('campaign_execution_id', $execution->id)->delete();
                
                // Deletar mensagens relacionadas (se existirem)
                CampaignMessage::where('campaign_execution_id', $execution->id)->delete();
                
                // Deletar a execução
                $execution->delete();
            });
            
            Log::info('Execução deletada com sucesso', [
                'execution_id' => $executionId,
                'campaign_name' => $execution->campaign_name,
                'user_id' => auth()->id(),
                'team_id' => $teamId
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Execução apagada com sucesso'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Erro ao deletar execução', [
                'execution_id' => $executionId,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao apagar execução: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 🗑️ APAGAR TODAS AS EXECUÇÕES
     * Remove todas as execuções da equipe atual
     */
    public function deleteAllExecutions()
    {
        try {
            $teamId = auth()->user()->currentTeam->id;
            
            // Contar execuções para log
            $executionsCount = CampaignExecution::where('team_id', $teamId)->count();
            
            if ($executionsCount === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhuma execução encontrada para apagar'
                ]);
            }
            
            DB::transaction(function () use ($teamId) {
                // Buscar todos os IDs das execuções
                $executionIds = CampaignExecution::where('team_id', $teamId)->pluck('id');
                
                // Deletar todos os contatos relacionados
                CampaignContact::whereIn('campaign_execution_id', $executionIds)->delete();
                
                // Deletar todas as mensagens relacionadas (se existirem)
                CampaignMessage::whereIn('campaign_execution_id', $executionIds)->delete();
                
                // Deletar todas as execuções
                CampaignExecution::where('team_id', $teamId)->delete();
            });
            
            Log::info('Todas as execuções deletadas com sucesso', [
                'executions_count' => $executionsCount,
                'user_id' => auth()->id(),
                'team_id' => $teamId
            ]);
            
            return response()->json([
                'success' => true,
                'message' => "{$executionsCount} execuções apagadas com sucesso"
            ]);
            
        } catch (\Exception $e) {
            Log::error('Erro ao deletar todas as execuções', [
                'error' => $e->getMessage(),
                'team_id' => $teamId
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao apagar execuções: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 🗑️ DELETE TODAS AS CAMPANHAS AUTOMATIZADAS
     * Remove todas as campanhas automatizadas da equipe atual
     */
    public function deleteAllCampaigns()
    {
        try {
            $teamId = auth()->user()->currentTeam->id;
            
            // Contar campanhas para log
            $campaignsCount = Campaign::where('team_id', $teamId)->count();
            
            if ($campaignsCount === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhuma campanha encontrada para apagar'
                ]);
            }
            
            DB::transaction(function () use ($teamId) {
                // Buscar todas as campanhas da equipe
                $campaignIds = Campaign::where('team_id', $teamId)->pluck('id');
                
                // Buscar todas as execuções relacionadas
                $executionIds = CampaignExecution::whereIn('campaign_id', $campaignIds)->pluck('id');
                
                // Deletar todos os contatos relacionados às execuções
                if ($executionIds->isNotEmpty()) {
                    CampaignContact::whereIn('campaign_execution_id', $executionIds)->delete();
                    CampaignMessage::whereIn('campaign_execution_id', $executionIds)->delete();
                }
                
                // Deletar todas as execuções relacionadas
                CampaignExecution::whereIn('campaign_id', $campaignIds)->delete();
                
                // Deletar todos os templates relacionados
                DB::table('campaign_templates')->whereIn('campaign_id', $campaignIds)->delete();
                
                // Deletar todas as campanhas
                Campaign::where('team_id', $teamId)->delete();
            });
            
            Log::info('Todas as campanhas automatizadas deletadas com sucesso', [
                'campaigns_count' => $campaignsCount,
                'user_id' => auth()->id(),
                'team_id' => $teamId
            ]);
            
            return response()->json([
                'success' => true,
                'message' => "{$campaignsCount} campanhas automatizadas apagadas com sucesso"
            ]);
            
        } catch (\Exception $e) {
            Log::error('Erro ao deletar todas as campanhas automatizadas', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
                'team_id' => $teamId
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao apagar campanhas: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 🔁 REENVIAR EXECUÇÃO DE CAMPANHA
     * Cria uma nova execução a partir de uma existente, clonando contatos conforme escopo
     */
    public function resendExecution(Request $request, CampaignExecution $execution): JsonResponse
    {
        Log::info('=== REENVIAR EXECUÇÃO DE CAMPANHA ===', [
            'user_id' => auth()->id(),
            'team_id' => auth()->user()->currentTeam->id,
            'execution_id' => $execution->id,
            'request_data' => $request->all()
        ]);

        $teamId = auth()->user()->currentTeam->id;
        $userId = auth()->id();

        // Autorização multi-tenant
        if ($execution->team_id !== $teamId) {
            return response()->json([
                'success' => false,
                'message' => 'Execução não encontrada ou acesso negado'
            ], 403);
        }

        // Impedir reenvio enquanto execução original está ativa
        if (in_array($execution->status, ['executando', 'agendada'])) {
            return response()->json([
                'success' => false,
                'message' => 'Execução ainda em andamento. Aguarde finalizar para reenviar.'
            ], 409);
        }

        // Validações de entrada
        $validated = $request->validate([
            'scope' => 'nullable|in:failed,pending,all,selected',
            'contact_ids' => 'nullable|array',
            'contact_ids.*' => 'integer',
            'schedule_type' => 'nullable|in:immediate,scheduled',
            'scheduled_at' => 'nullable|required_if:schedule_type,scheduled|date|after:now',
            'message_type' => 'nullable|in:text,image,document',
            'message_template' => 'nullable|string|max:2000',
            'delay_between_messages' => 'nullable|integer|min:1|max:60',
            'max_retries' => 'nullable|integer|min:1|max:5',
            'deduplicate' => 'nullable|boolean'
        ]);

        $scope = $validated['scope'] ?? 'failed'; // padrão: reenviar falhados
        // Permitir alias do frontend: deduplicate_phone
        $deduplicate = (bool)($validated['deduplicate'] ?? $request->boolean('deduplicate_phone') ?? false);

        try {
            DB::beginTransaction();

            // Selecionar contatos a serem clonados
            $contactsQuery = CampaignContact::query()
                ->where('team_id', $teamId)
                ->where('campaign_execution_id', $execution->id);

            if ($scope === 'failed') {
                $contactsQuery->where('status', 'failed');
            } elseif ($scope === 'pending') {
                $contactsQuery->where('status', 'pending');
            } elseif ($scope === 'all') {
                $contactsQuery->whereIn('status', ['failed', 'pending']);
            } elseif ($scope === 'selected') {
                $ids = $validated['contact_ids'] ?? [];
                if (empty($ids)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Nenhum contato selecionado para reenvio'
                    ], 422);
                }
                $contactsQuery->whereIn('id', $ids);
            }

            $contactsToClone = $contactsQuery->get();

            if ($contactsToClone->isEmpty()) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum contato correspondente ao escopo para reenvio'
                ], 404);
            }

            // Deduplicação por telefone, se solicitado
            if ($deduplicate) {
                $uniqueByPhone = [];
                foreach ($contactsToClone as $c) {
                    $phoneKey = preg_replace('/\D+/', '', $c->phone ?? '');
                    if ($phoneKey === '') { $phoneKey = (string)$c->id; }
                    if (!isset($uniqueByPhone[$phoneKey])) {
                        $uniqueByPhone[$phoneKey] = $c;
                    }
                }
                $contactsToClone = collect(array_values($uniqueByPhone));
            }

            // Determinar atributos da nova execução
            $newMessageType = $validated['message_type'] ?? $execution->message_type;
            $newMessageTemplate = $validated['message_template'] ?? $execution->message_template;
            $newDelay = $validated['delay_between_messages'] ?? $execution->delay_between_messages ?? 3;
            $newRetries = $validated['max_retries'] ?? $execution->max_retries ?? 3;
            // Mapear schedule a partir do frontend (send_immediately) quando não vier schedule_type
            $scheduleType = $validated['schedule_type'] ?? ($request->boolean('send_immediately', true) ? 'immediate' : 'scheduled');
            $scheduledAtInput = $validated['scheduled_at'] ?? $request->input('scheduled_at');
            $scheduledAt = $scheduleType === 'scheduled' ? ($scheduledAtInput ?: now()) : now();

            // Criar nova execução de reenvio
            $newExecution = CampaignExecution::create([
                'team_id' => $teamId,
                'user_id' => $userId,
                'campaign_id' => $execution->campaign_id,
                'campaign_name' => ($execution->campaign_name ?: 'Campanha') . ' (Reenvio)',
                'message_type' => $newMessageType,
                'message_template' => $newMessageTemplate,
                'media_path' => $execution->media_path,
                'scheduled_at' => $scheduledAt,
                'status' => 'agendada',
                'execution_type' => 'bulk-resend',
                'total_contacts' => $contactsToClone->count(),
                'total_messages' => $contactsToClone->count(),
                'messages_sent' => 0,
                'messages_failed' => 0,
                'pending_count' => $contactsToClone->count(),
                'success_count' => 0,
                'failed_count' => 0,
                'delay_between_messages' => $newDelay,
                'max_retries' => $newRetries,
                'progress_percentage' => 0,
            ]);

            // Clonar contatos
            $newContacts = [];
            foreach ($contactsToClone as $contact) {
                // Garantir que arrays sejam serializados corretamente ao usar Query Builder
                $variables = $contact->variables;
                if (!is_null($variables) && !is_string($variables)) {
                    $variables = json_encode($variables);
                }

                $customMessage = $contact->custom_message;
                if (!is_null($customMessage) && !is_string($customMessage)) {
                    $customMessage = json_encode($customMessage);
                }

                // Normalizar o valor de 'source' para corresponder ao ENUM permitido
                $originalSource = $contact->source;
                $allowedSources = ['customers', 'csv_import', 'manual_input'];
                $normalizedSource = in_array($originalSource, $allowedSources, true)
                    ? $originalSource
                    : 'customers';

                $newContacts[] = [
                    'team_id' => $teamId,
                    'campaign_execution_id' => $newExecution->id,
                    'customer_id' => $contact->customer_id,
                    'name' => $contact->name,
                    'phone' => $contact->phone,
                    'custom_message' => $customMessage,
                    'variables' => $variables,
                    'source' => $normalizedSource,
                    'status' => 'pending',
                    'error_message' => null,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }

            DB::table('campaign_contacts')->insert($newContacts);

            Log::info('Contatos clonados para reenvio', [
                'original_execution_id' => $execution->id,
                'new_execution_id' => $newExecution->id,
                'count' => count($newContacts)
            ]);

            // Disparar job se imediato
            if ($scheduleType === 'immediate') {
                Log::info('Despachando job de reenvio', ['new_execution_id' => $newExecution->id]);
                ProcessBulkCampaign::dispatch($newExecution->id);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Reenvio criado com sucesso!',
                'new_execution_id' => $newExecution->id,
                'total_contacts' => $contactsToClone->count()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Erro ao criar reenvio de campanha', [
                'execution_id' => $execution->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao criar reenvio: ' . $e->getMessage()
            ], 500);
        }
    }

    public function activate(Campaign $campaign)
    {
        try {
            $teamId = auth()->user()->currentTeam->id;
            $team = auth()->user()->currentTeam;
            
            if ($campaign->team_id !== $teamId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Campanha não encontrada ou acesso negado'
                ], 403);
            }
            
            $templates = $campaign->templates;
            $templateCount = $templates->count();
            $attemptNumbersCovered = $templates->pluck('attempt_number')->toArray();
            
            $whatsAppManager = app()->makeWith(\App\Services\Refactored\WhatsAppManager::class, [
                'team' => $team
            ]);
            $whatsAppStatus = $whatsAppManager->getConnectionStatus();
            $whatsAppConnected = $whatsAppStatus['connected'] && 
                                in_array($whatsAppStatus['state'] ?? $whatsAppStatus['status'] ?? '', ['open', 'connected']);
            
            $quotaService = app(\App\Services\PlanQuotaService::class);
            $quotaCheck = $quotaService->canPerformAction($team, 'whatsapp', 1);
            $hasQuota = $quotaCheck['allowed'] ?? false;
            
            $hasEligibleTransactions = true;
            if ($campaign->trigger_type !== 'manual') {
                $eligibleCount = \App\Models\FinancialTransaction::where('team_id', $teamId)
                    ->where('type', 'receivable')
                    ->where('status', '!=', 'paid')
                    ->count();
                $hasEligibleTransactions = $eligibleCount > 0;
            }
            
            $validationResult = \App\Services\CampaignBusinessRules::canActivateCampaign([
                'template_count' => $templateCount,
                'max_attempts' => $campaign->max_attempts,
                'attempt_numbers_covered' => $attemptNumbersCovered,
                'whatsapp_connected' => $whatsAppConnected,
                'has_quota' => $hasQuota,
                'trigger_type' => $campaign->trigger_type,
                'has_eligible_transactions' => $hasEligibleTransactions
            ]);
            
            if (!$validationResult['can_activate']) {
                Log::warning('[Campaign Activate] Validação falhou', [
                    'campaign_id' => $campaign->id,
                    'errors' => $validationResult['errors']
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Não é possível ativar a campanha',
                    'errors' => $validationResult['errors']
                ], 422);
            }
            
            $campaign->update([
                'active' => true,
                'status' => 'ativa'
            ]);
            
            Log::info('[Campaign Activate] Campanha ativada com sucesso', [
                'campaign_id' => $campaign->id,
                'template_count' => $templateCount,
                'whatsapp_connected' => $whatsAppConnected,
                'has_quota' => $hasQuota
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Campanha ativada com sucesso',
                'campaign' => $campaign
            ]);
            
        } catch (\Exception $e) {
            Log::error('[Campaign Activate] Erro', [
                'campaign_id' => $campaign->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao ativar campanha: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function deactivate(Campaign $campaign)
    {
        try {
            $teamId = auth()->user()->currentTeam->id;
            
            if ($campaign->team_id !== $teamId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Campanha não encontrada ou acesso negado'
                ], 403);
            }
            
            $campaign->update([
                'active' => false,
                'status' => 'inativa'
            ]);
            
            Log::info('[Campaign Deactivate] Campanha desativada', ['campaign_id' => $campaign->id]);
            
            return response()->json([
                'success' => true,
                'message' => 'Campanha desativada com sucesso',
                'campaign' => $campaign
            ]);
            
        } catch (\Exception $e) {
            Log::error('[Campaign Deactivate] Erro', [
                'campaign_id' => $campaign->id,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao desativar campanha: ' . $e->getMessage()
            ], 500);
        }
    }
}
