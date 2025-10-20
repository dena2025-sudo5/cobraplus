<?php

namespace App\Services;

use App\Models\SupportTicket;
use App\Models\SupportTicketAudit;
use App\Models\User;
use Illuminate\Support\Facades\Request;

class SupportTicketAuditService
{
    public function logAction(
        SupportTicket $ticket,
        User $user,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $description = null
    ): SupportTicketAudit {
        return SupportTicketAudit::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'team_id' => $ticket->team_id,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'description' => $description,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    public function getTicketHistory(SupportTicket $ticket): \Illuminate\Database\Eloquent\Collection
    {
        return $ticket->audits()
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getRecentAudits(int $limit = 50): \Illuminate\Database\Eloquent\Collection
    {
        return SupportTicketAudit::withoutGlobalScope(\App\Models\Scopes\TeamScope::class)
            ->with(['ticket', 'user'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    public function getTeamAudits(int $teamId, int $limit = 50): \Illuminate\Database\Eloquent\Collection
    {
        return SupportTicketAudit::where('team_id', $teamId)
            ->with(['ticket', 'user'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }
}
