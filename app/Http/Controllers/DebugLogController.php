<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DebugLogController extends Controller
{
    public function logFrontend(Request $request)
    {
        $data = $request->validate([
            'level' => 'required|string|in:info,warning,error,debug',
            'message' => 'required|string',
            'context' => 'nullable|array'
        ]);
        
        $user = auth()->user();
        $context = array_merge($data['context'] ?? [], [
            'user_id' => $user?->id,
            'user_email' => $user?->email,
            'timestamp' => now()->toISOString(),
            'source' => 'frontend'
        ]);
        
        switch ($data['level']) {
            case 'error':
                Log::error("FRONTEND: " . $data['message'], $context);
                break;
            case 'warning':
                Log::warning("FRONTEND: " . $data['message'], $context);
                break;
            case 'debug':
                debug_log("FRONTEND: " . $data['message'], $context);
                break;
            default:
                debug_log("FRONTEND: " . $data['message'], $context);
        }
        
        return response()->json(['status' => 'logged']);
    }
}