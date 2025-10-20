<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;

class CheckoutTrackingController extends Controller
{
    /**
     * Store a checkout tracking event
     */
    public function track(Request $request): JsonResponse
    {
        try {
            // Rate limiting: max 50 events per session per minute
            $sessionId = $request->input('session_id');
            if ($sessionId) {
                $recentCount = DB::table('checkout_events')
                    ->where('session_id', $sessionId)
                    ->where('created_at', '>=', now()->subMinute())
                    ->count();
                    
                if ($recentCount >= 50) {
                    return response(['error' => 'Rate limit exceeded'], 429);
                }
            }
            
            $validated = $request->validate([
                'session_id' => 'required|string|max:64',
                'step' => 'required|string|max:50',
                'team_id' => 'nullable|integer',
                'user_id' => 'nullable|integer',
                'plan_id' => 'nullable|integer',
                'payment_method' => 'nullable|string|max:20',
                'status' => 'nullable|string|max:20',
                'error_code' => 'nullable|string|max:100',
                'metadata' => 'nullable|array'
            ]);
            
            // Auto-populate user and team if authenticated
            if (Auth::check()) {
                $validated['user_id'] = $validated['user_id'] ?? Auth::id();
                $validated['team_id'] = $validated['team_id'] ?? Auth::user()->currentTeam?->id;
            }
            
            // Sanitize metadata to prevent PII leakage
            if ($validated['metadata'] ?? null) {
                $sanitized = array_filter($validated['metadata'], function($key) {
                    return !in_array(strtolower($key), ['password', 'token', 'secret', 'key', 'email', 'phone', 'cpf', 'cnpj']);
                }, ARRAY_FILTER_USE_KEY);
                $validated['metadata'] = $sanitized;
            }
            
            DB::table('checkout_events')->insert([
                'session_id' => $validated['session_id'],
                'team_id' => $validated['team_id'],
                'user_id' => $validated['user_id'],
                'plan_id' => $validated['plan_id'],
                'payment_method' => $validated['payment_method'],
                'status' => $validated['status'],
                'step' => $validated['step'],
                'error_code' => $validated['error_code'],
                'metadata' => $validated['metadata'] ? json_encode($validated['metadata']) : null,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            return response(['success' => true], 200);
            
        } catch (\Exception $e) {
            Log::warning('Checkout tracking failed', [
                'error' => $e->getMessage(),
                'session_id' => $request->input('session_id'),
                'step' => $request->input('step')
            ]);
            
            // Return success to avoid breaking user flow
            return response(['success' => true], 200);
        }
    }
    
    /**
     * Get conversion funnel analytics for admin (last 24h)
     */
    public function analytics(Request $request): JsonResponse
    {
        try {
            // Only allow authenticated users from tenant 1 (super admin)
            if (!Auth::check() || Auth::user()->currentTeam?->id !== 1) {
                return response(['error' => 'Unauthorized'], 403);
            }
            
            $hours = min($request->input('hours', 24), 168); // Max 7 days
            
            $events = DB::table('checkout_events')
                ->select('step', DB::raw('COUNT(*) as count'))
                ->where('created_at', '>=', now()->subHours($hours))
                ->groupBy('step')
                ->orderBy('count', 'desc')
                ->get();
                
            $conversions = DB::table('checkout_events')
                ->select('session_id', 'step', 'payment_method', 'status')
                ->where('created_at', '>=', now()->subHours($hours))
                ->orderBy('created_at')
                ->get()
                ->groupBy('session_id');
                
            $funnel = [
                'checkout_view' => 0,
                'method_select' => 0,
                'pix_qr_generated' => 0,
                'payment_initiated' => 0,
                'payment_approved' => 0,
                'payment_failed' => 0,
                'abandoned' => 0
            ];
            
            foreach ($events as $event) {
                if (isset($funnel[$event->step])) {
                    $funnel[$event->step] = $event->count;
                }
            }
            
            return response([
                'funnel' => $funnel,
                'total_sessions' => $conversions->count(),
                'period_hours' => $hours
            ]);
            
        } catch (\Exception $e) {
            Log::error('Analytics query failed', ['error' => $e->getMessage()]);
            return response(['error' => 'Analytics unavailable'], 500);
        }
    }
}
