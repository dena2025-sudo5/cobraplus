<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\CustomerEmailService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class MarketingController extends Controller
{
    /**
     * Página de envio de emails para clientes
     */
    public function customerEmails(): InertiaResponse
    {
        $teamId = auth()->user()->current_team_id;
        
        // Buscar clientes do time
        $customers = \App\Models\Customer::where('team_id', $teamId)
            ->select('id', 'name', 'email', 'phone', 'document')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('name')
            ->get();

        // Buscar variáveis disponíveis
        $availableVariables = \App\Services\CustomerEmailService::getAvailableVariables();

        return Inertia::render('Marketing/CustomerEmails', [
            'customers' => $customers,
            'availableVariables' => $availableVariables,
        ]);
    }

    /**
     * Envia email personalizado para cliente(s)
     */
    public function sendCustomerEmail(Request $request)
    {
        \Log::info('MarketingController::sendCustomerEmail - Iniciando', [
            'user_id' => auth()->id(),
            'request_data' => $request->all()
        ]);

        try {
            $request->validate([
                'customer_ids' => 'required|array|min:1',
                'customer_ids.*' => 'exists:customers,id',
                'subject' => 'required|string|max:255',
                'message' => 'required|string',
                'message_type' => 'required|string|in:notification,payment_reminder,payment_confirmation,overdue_notice'
            ]);

            \Log::info('MarketingController::sendCustomerEmail - Validação passou');

            $teamId = auth()->user()->current_team_id;
            \Log::info('MarketingController::sendCustomerEmail - Team ID', ['team_id' => $teamId]);
            
            $customerEmailService = new \App\Services\CustomerEmailService($teamId);
            \Log::info('MarketingController::sendCustomerEmail - CustomerEmailService criado');
            
            // Buscar clientes
            $customers = \App\Models\Customer::whereIn('id', $request->customer_ids)
                ->where('team_id', $teamId)
                ->get();

            \Log::info('MarketingController::sendCustomerEmail - Clientes encontrados', [
                'count' => $customers->count(),
                'customer_ids' => $customers->pluck('id')->toArray()
            ]);

            if ($customers->isEmpty()) {
                \Log::warning('MarketingController::sendCustomerEmail - Nenhum cliente encontrado');
                return response()->json([
                    'success' => false,
                    'message' => 'Nenhum cliente encontrado'
                ], 404);
            }

            // Enviar emails
            if ($customers->count() === 1) {
                \Log::info('MarketingController::sendCustomerEmail - Enviando email único');
                $result = $customerEmailService->sendCustomerEmail(
                    $customers->first(),
                    $request->subject,
                    $request->message,
                    $request->message_type
                );
            } else {
                \Log::info('MarketingController::sendCustomerEmail - Enviando emails em lote');
                $result = $customerEmailService->sendBulkEmails(
                    $customers->toArray(),
                    $request->subject,
                    $request->message,
                    $request->message_type
                );
            }

            \Log::info('MarketingController::sendCustomerEmail - Resultado', $result);
            return redirect()->back()->with('result', $result);

        } catch (\Exception $e) {
            \Log::error('MarketingController::sendCustomerEmail - Erro capturado', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return redirect()->back()->with('result', [
                'success' => false,
                'message' => 'Erro ao enviar email: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Envia lembrete de pagamento para cliente
     */
    public function sendPaymentReminder(Request $request)
    {
        try {
            $request->validate([
                'customer_id' => 'required|exists:customers,id',
                'transaction_id' => 'required|exists:financial_transactions,id'
            ]);

            $teamId = auth()->user()->current_team_id;
            $customerEmailService = new CustomerEmailService($teamId);
            
            $result = $customerEmailService->sendPaymentReminder(
                $request->customer_id,
                $request->transaction_id
            );

            return response()->json($result);

        } catch (\Exception $e) {
            \Log::error('MarketingController::sendPaymentReminder - Erro', [
                'error' => $e->getMessage(),
                'customer_id' => $request->customer_id ?? null,
                'transaction_id' => $request->transaction_id ?? null
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao enviar lembrete: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Envia confirmação de pagamento para cliente
     */
    public function sendPaymentConfirmation(Request $request)
    {
        try {
            $request->validate([
                'customer_id' => 'required|exists:customers,id',
                'transaction_id' => 'required|exists:financial_transactions,id'
            ]);

            $teamId = auth()->user()->current_team_id;
            $customerEmailService = new CustomerEmailService($teamId);
            
            $result = $customerEmailService->sendPaymentConfirmation(
                $request->customer_id,
                $request->transaction_id
            );

            return response()->json($result);

        } catch (\Exception $e) {
            \Log::error('MarketingController::sendPaymentConfirmation - Erro', [
                'error' => $e->getMessage(),
                'customer_id' => $request->customer_id ?? null,
                'transaction_id' => $request->transaction_id ?? null
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erro ao enviar confirmação: ' . $e->getMessage()
            ], 500);
        }
    }
}