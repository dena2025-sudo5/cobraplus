<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PaymentStatusController extends Controller
{
    /**
     * Retorna o status dos pagamentos da equipe atual
     */
    public function getPaymentStatus(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $team = $user->currentTeam;
            
            if (!$team) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Equipe não encontrada'
                ], 400);
            }

            // Buscar pagamentos relevantes dos últimos 7 dias
            $payments = Payment::query()
                ->where('team_id', $team->id)
                ->where('created_at', '>=', Carbon::now()->subDays(7))
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($payment) {
                    return [
                        'id' => $payment->id,
                        'mp_payment_id' => $payment->mp_payment_id,
                        'status' => $payment->status,
                        'mp_status' => $payment->mp_status,
                        'amount' => $payment->amount,
                        'currency' => $payment->currency,
                        'payment_method' => $payment->payment_method,
                        'description' => $payment->description,
                        'qr_code' => $payment->qr_code,
                        'expires_at' => $payment->expires_at?->toISOString(),
                        'created_at' => $payment->created_at->toISOString(),
                        'updated_at' => $payment->updated_at->toISOString(),
                        'processed_at' => $payment->processed_at?->toISOString(),
                        // Informações úteis para o frontend
                        'is_expired' => $payment->isExpired(),
                        'is_pix' => $payment->isPix(),
                        'is_pending' => $payment->isPending(),
                        'is_approved' => $payment->isApproved(),
                        'time_until_expiry' => $payment->expires_at ? 
                            max(0, $payment->expires_at->diffInMinutes(now())) : null
                    ];
                });

            // Estatísticas úteis
            $stats = [
                'total' => $payments->count(),
                'pending' => $payments->where('status', 'pending')->count(),
                'approved' => $payments->where('status', 'approved')->count(),
                'expired' => $payments->where('status', 'expired')->count(),
                'rejected' => $payments->where('status', 'rejected')->count(),
                'pix_pending' => $payments->where('payment_method', 'pix')
                                        ->where('status', 'pending')->count(),
                'pix_expired' => $payments->where('payment_method', 'pix')
                                       ->where('status', 'expired')->count()
            ];

            Log::info('PaymentStatusController: Status consultado', [
                'team_id' => $team->id,
                'user_id' => $user->id,
                'stats' => $stats
            ]);

            return new JsonResponse([
                'success' => true,
                'payments' => $payments,
                'stats' => $stats,
                'team_id' => $team->id
            ]);

        } catch (\Exception $e) {
            Log::error('PaymentStatusController: Erro ao consultar status', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id()
            ]);

            return new JsonResponse([
                'success' => false,
                'message' => 'Erro interno do servidor'
            ], 500);
        }
    }

    /**
     * Retorna apenas pagamentos PIX expirados (para alertas específicos)
     */
    public function getExpiredPixPayments(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $team = $user->currentTeam;
            
            if (!$team) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Equipe não encontrada'
                ], 400);
            }

            // Buscar apenas PIX expirados dos últimos 3 dias
            $expiredPix = Payment::query()
                ->where('team_id', $team->id)
                ->where('payment_method', 'pix')
                ->where('status', 'expired')
                ->where('created_at', '>=', Carbon::now()->subDays(3))
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($payment) {
                    return [
                        'id' => $payment->id,
                        'amount' => $payment->amount,
                        'description' => $payment->description,
                        'expires_at' => $payment->expires_at?->toISOString(),
                        'created_at' => $payment->created_at->toISOString()
                    ];
                });

            return new JsonResponse([
                'success' => true,
                'expired_pix' => $expiredPix,
                'count' => $expiredPix->count()
            ]);

        } catch (\Exception $e) {
            Log::error('PaymentStatusController: Erro ao consultar PIX expirados', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id()
            ]);

            return new JsonResponse([
                'success' => false,
                'message' => 'Erro interno do servidor'
            ], 500);
        }
    }
}
