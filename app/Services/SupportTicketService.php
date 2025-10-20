<?php

namespace App\Services;

use App\Models\SupportTicket;
use App\Models\Team;
use App\Models\User;
use App\Models\SupportTicketCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SupportTicketService
{
    public function __construct(
        private SupportTicketAuditService $auditService
    ) {}

    public function createTicket(array $data, User $user): SupportTicket
    {
        return DB::transaction(function () use ($data, $user) {
            $channelType = $data['channel_type'] ?? SupportTicket::DEFAULT_CHANNEL_TYPE;
            $isExternal = $channelType === SupportTicket::CHANNEL_EXTERNAL;
            
            $ticketData = [
                'team_id' => $user->current_team_id,
                'channel_type' => $channelType,
                'category_id' => $data['category_id'] ?? null,
                'subject' => $data['subject'],
                'description' => $data['description'],
                'priority' => $data['priority'] ?? 'medium',
                'status' => 'open',
                'opened_by_user_id' => $user->id,
                'last_activity_at' => now(),
            ];

            if ($isExternal) {
                $ticketData['requester_team_id'] = $user->current_team_id;
                $ticketData['is_external_support'] = true;
            }

            $ticket = SupportTicket::create($ticketData);

            $this->auditService->logAction(
                $ticket,
                $user,
                'created',
                null,
                ['status' => 'open', 'priority' => $ticket->priority, 'channel_type' => $channelType],
                $isExternal ? 'Ticket de suporte externo criado' : 'Ticket criado'
            );

            Log::info('Support ticket created', [
                'ticket_id' => $ticket->id,
                'team_id' => $ticket->team_id,
                'channel_type' => $channelType,
                'is_external' => $isExternal,
                'user_id' => $user->id
            ]);

            return $ticket->fresh(['category', 'opener', 'team', 'requesterTeam']);
        });
    }

    public function updateTicket(SupportTicket $ticket, array $data, User $user): SupportTicket
    {
        return DB::transaction(function () use ($ticket, $data, $user) {
            $oldValues = $ticket->only(['subject', 'description', 'category_id', 'priority']);
            
            $ticket->update([
                'subject' => $data['subject'] ?? $ticket->subject,
                'description' => $data['description'] ?? $ticket->description,
                'category_id' => $data['category_id'] ?? $ticket->category_id,
                'priority' => $data['priority'] ?? $ticket->priority,
                'last_activity_at' => now(),
            ]);

            $newValues = $ticket->only(['subject', 'description', 'category_id', 'priority']);

            if ($oldValues !== $newValues) {
                $this->auditService->logAction(
                    $ticket,
                    $user,
                    'updated',
                    $oldValues,
                    $newValues,
                    'Ticket atualizado'
                );
            }

            return $ticket->fresh(['category', 'opener', 'assignee', 'team']);
        });
    }

    public function assignTicket(SupportTicket $ticket, ?int $assigneeId, User $user): SupportTicket
    {
        return DB::transaction(function () use ($ticket, $assigneeId, $user) {
            $oldAssigneeId = $ticket->assigned_to_user_id;
            
            $ticket->update([
                'assigned_to_user_id' => $assigneeId,
                'last_activity_at' => now(),
            ]);

            $this->auditService->logAction(
                $ticket,
                $user,
                'assigned',
                ['assigned_to_user_id' => $oldAssigneeId],
                ['assigned_to_user_id' => $assigneeId],
                $assigneeId ? 'Ticket atribuído' : 'Atribuição removida'
            );

            return $ticket->fresh(['assignee']);
        });
    }

    public function changeStatus(SupportTicket $ticket, string $newStatus, User $user): SupportTicket
    {
        return DB::transaction(function () use ($ticket, $newStatus, $user) {
            $oldStatus = $ticket->status;
            
            $updateData = [
                'status' => $newStatus,
                'last_activity_at' => now(),
            ];

            if ($newStatus === 'resolved' && !$ticket->resolved_at) {
                $updateData['resolved_at'] = now();
            }

            if ($newStatus === 'closed' && !$ticket->closed_at) {
                $updateData['closed_at'] = now();
            }

            $ticket->update($updateData);

            $this->auditService->logAction(
                $ticket,
                $user,
                'status_changed',
                ['status' => $oldStatus],
                ['status' => $newStatus],
                "Status alterado de {$oldStatus} para {$newStatus}"
            );

            return $ticket;
        });
    }

    public function changePriority(SupportTicket $ticket, string $newPriority, User $user): SupportTicket
    {
        return DB::transaction(function () use ($ticket, $newPriority, $user) {
            $oldPriority = $ticket->priority;
            
            $ticket->update([
                'priority' => $newPriority,
                'last_activity_at' => now(),
            ]);

            $this->auditService->logAction(
                $ticket,
                $user,
                'priority_changed',
                ['priority' => $oldPriority],
                ['priority' => $newPriority],
                "Prioridade alterada de {$oldPriority} para {$newPriority}"
            );

            return $ticket;
        });
    }

    public function closeTicket(SupportTicket $ticket, User $user): SupportTicket
    {
        return $this->changeStatus($ticket, 'closed', $user);
    }

    public function reopenTicket(SupportTicket $ticket, User $user): SupportTicket
    {
        return DB::transaction(function () use ($ticket, $user) {
            $ticket->update([
                'status' => 'open',
                'resolved_at' => null,
                'closed_at' => null,
                'last_activity_at' => now(),
            ]);

            $this->auditService->logAction(
                $ticket,
                $user,
                'reopened',
                ['status' => $ticket->getOriginal('status')],
                ['status' => 'open'],
                'Ticket reaberto'
            );

            return $ticket;
        });
    }

    public function getTicketStats(Team $team): array
    {
        return [
            'total' => SupportTicket::where('team_id', $team->id)->count(),
            'open' => SupportTicket::where('team_id', $team->id)->where('status', 'open')->count(),
            'in_progress' => SupportTicket::where('team_id', $team->id)->where('status', 'in_progress')->count(),
            'waiting_customer' => SupportTicket::where('team_id', $team->id)->where('status', 'waiting_customer')->count(),
            'resolved' => SupportTicket::where('team_id', $team->id)->where('status', 'resolved')->count(),
            'closed' => SupportTicket::where('team_id', $team->id)->where('status', 'closed')->count(),
        ];
    }

    public function getAllTicketsStats(): array
    {
        return [
            'total' => SupportTicket::withoutGlobalScope('team_scope_conditional')->count(),
            'open' => SupportTicket::withoutGlobalScope('team_scope_conditional')->where('status', 'open')->count(),
            'in_progress' => SupportTicket::withoutGlobalScope('team_scope_conditional')->where('status', 'in_progress')->count(),
            'urgent' => SupportTicket::withoutGlobalScope('team_scope_conditional')->where('priority', 'urgent')->count(),
            'unassigned' => SupportTicket::withoutGlobalScope('team_scope_conditional')->whereNull('assigned_to_user_id')->count(),
        ];
    }
}
