<?php

namespace App\Http\Controllers;

use App\Models\NotificationRule;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Artisan;

class WebhookNotificationController extends Controller
{
    /**
     * Process notification rules via webhook
     * POST /api/webhooks/process-notifications
     */
    public function processNotifications(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'secret_key' => 'required|string',
            'team_id' => 'nullable|integer|exists:teams,id',
            'rule_ids' => 'nullable|array',
            'rule_ids.*' => 'integer|exists:notification_rules,id',
            'dry_run' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Dados inválidos',
                'details' => $validator->errors()
            ], 400);
        }

        // Verificar chave secreta
        if ($request->secret_key !== config('app.webhook_secret', env('WEBHOOK_SECRET_KEY'))) {
            Log::warning('Tentativa de acesso não autorizado ao webhook de notificações', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'secret_provided' => $request->secret_key
            ]);

            return new JsonResponse([
                'success' => false,
                'error' => 'Chave secreta inválida'
            ], 401);
        }

        try {
            $teamId = $request->team_id;
            $ruleIds = $request->rule_ids;
            $dryRun = $request->boolean('dry_run', false);

            Log::info('Webhook de notificações iniciado', [
                'team_id' => $teamId,
                'rule_ids' => $ruleIds,
                'dry_run' => $dryRun,
                'ip' => $request->ip()
            ]);

            // Buscar regras conforme parâmetros para estatísticas
            $query = NotificationRule::query()->where('is_active', true);
            
            if ($teamId) {
                $query->where('team_id', $teamId);
            }
            
            if ($ruleIds) {
                $query->whereIn('id', $ruleIds);
            }

            $rules = $query->get();

            if ($rules->isEmpty()) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Nenhuma regra ativa encontrada',
                    'total_processed' => 0,
                    'total_sent' => 0
                ]);
            }

            // Usar comando Artisan existente para processar regras
            $options = [];
            if ($dryRun) {
                $options['--dry-run'] = true;
            }
            if ($teamId) {
                $options['--team-id'] = $teamId;
            }

            $exitCode = Artisan::call('notifications:process-rules', $options);
            $output = Artisan::output();

            // Parse da saída para estatísticas
            preg_match('/(\d+) regras processadas/', $output, $rulesMatch);
            preg_match('/(\d+) mensagens enviadas/', $output, $messagesMatch);
            
            $totalProcessed = isset($rulesMatch[1]) ? (int)$rulesMatch[1] : $rules->count();
            $totalSent = isset($messagesMatch[1]) ? (int)$messagesMatch[1] : 0;

            $response = [
                'success' => $exitCode === 0,
                'message' => $exitCode === 0 ? 'Processamento concluído com sucesso' : 'Processamento concluído com erros',
                'total_rules' => $rules->count(),
                'total_processed' => $totalProcessed,
                'total_sent' => $totalSent,
                'dry_run' => $dryRun,
                'timestamp' => now()->toISOString(),
                'execution_time' => round(microtime(true) - $_SERVER['REQUEST_TIME_FLOAT'], 2) . 's'
            ];

            Log::info('Webhook de notificações concluído', [
                'total_rules' => $rules->count(),
                'total_processed' => $totalProcessed,
                'total_sent' => $totalSent,
                'exit_code' => $exitCode,
                'dry_run' => $dryRun
            ]);

            return new JsonResponse($response);

        } catch (\Exception $e) {
            Log::error('Erro crítico no webhook de notificações', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'ip' => $request->ip()
            ]);

            return new JsonResponse([
                'success' => false,
                'error' => 'Erro interno do servidor',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Health check endpoint
     * GET /api/webhooks/health
     */
    public function health(): JsonResponse
    {
        return new JsonResponse([
            'status' => 'healthy',
            'service' => 'CobraPLus Webhook Notifications',
            'timestamp' => now()->toISOString(),
            'version' => '1.0.0',
            'server_time' => now()->format('Y-m-d H:i:s')
        ]);
    }

    /**
     * Evolution API status webhook endpoint
     * POST /api/webhooks/evolution-api/status
     */
    public function evolutionApiStatus(Request $request): JsonResponse
    {
        Log::info('Status update received from Evolution API', [
            'data' => $request->all(),
            'ip' => $request->ip()
        ]);

        return new JsonResponse([
            'success' => true,
            'message' => 'Status update received',
            'timestamp' => now()->toISOString()
        ]);
    }
}