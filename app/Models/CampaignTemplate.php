<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class CampaignTemplate extends Model
{
    protected $fillable = [
        'team_id',
        'campaign_id',
        'name',
        'subject',
        'message',
        'message_type',
        'media_url',
        'variables',
        'attempt_number',
        'is_default'
    ];

    protected $casts = [
        'variables' => 'array',
        'is_default' => 'boolean'
    ];

    // Relacionamentos
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    // Scope para multi-tenant
    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    // Métodos auxiliares
    public function replaceVariables($customer, $financialTransaction = null)
    {
        $message = $this->message;
        $variables = [
            '{{nome}}' => $customer->name,
            '{{primeiro_nome}}' => explode(' ', $customer->name)[0],
            '{{empresa}}' => \App\Models\SystemConfiguration::getForTeam($customer->team_id, 'company_name', 'CobraPLus'),
            '{{telefone}}' => $customer->phone,
            '{{email}}' => $customer->email
        ];

        if ($financialTransaction) {
            $dueDate = $financialTransaction->due_date ? Carbon::parse($financialTransaction->due_date) : now();
            $variables = array_merge($variables, [
                '{{valor}}' => 'R$ ' . number_format($financialTransaction->amount, 2, ',', '.'),
                '{{vencimento}}' => $dueDate->format('d/m/Y'),
                '{{dias_atraso}}' => $dueDate->isPast() ? $dueDate->diffInDays(now()) : 0,
                '{{descricao}}' => $financialTransaction->description
            ]);
        }

        foreach ($variables as $placeholder => $value) {
            $message = str_replace($placeholder, $value, $message);
        }

        return $message;
    }

    public function getAvailableVariables()
    {
        return [
            '{{nome}}' => 'Nome completo do cliente',
            '{{primeiro_nome}}' => 'Primeiro nome do cliente',
            '{{empresa}}' => 'Nome da empresa',
            '{{telefone}}' => 'Telefone do cliente',
            '{{email}}' => 'E-mail do cliente',
            '{{valor}}' => 'Valor da mensalidade/cobrança',
            '{{vencimento}}' => 'Data de vencimento',
            '{{dias_atraso}}' => 'Dias em atraso',
            '{{descricao}}' => 'Descrição da transação'
        ];
    }



    // Métodos de estatísticas
    public function getUsageCount(): int
    {
        return \DB::table('campaign_messages')
            ->join('campaign_executions', 'campaign_messages.execution_id', '=', 'campaign_executions.id')
            ->where('campaign_executions.campaign_id', $this->campaign_id)
            ->count();
    }

    public function getLastUsedDate(): ?string
    {
        $lastMessage = \DB::table('campaign_messages')
            ->join('campaign_executions', 'campaign_messages.execution_id', '=', 'campaign_executions.id')
            ->where('campaign_executions.campaign_id', $this->campaign_id)
            ->orderBy('campaign_messages.sent_at', 'desc')
            ->first();

        return $lastMessage ? date('d/m/Y H:i', strtotime($lastMessage->sent_at)) : null;
    }

    public function getSuccessRate(): float
    {
        $total = $this->getUsageCount();
        if ($total === 0) return 0.0;

        $successful = \DB::table('campaign_messages')
            ->join('campaign_executions', 'campaign_messages.execution_id', '=', 'campaign_executions.id')
            ->where('campaign_executions.campaign_id', $this->campaign_id)
            ->where('campaign_messages.status', 'enviada')
            ->count();

        return round(($successful / $total) * 100, 1);
    }

    public function getLastUsed(): ?string
    {
        $lastMessage = \DB::table('campaign_messages')
            ->join('campaign_executions', 'campaign_messages.execution_id', '=', 'campaign_executions.id')
            ->where('campaign_executions.campaign_id', $this->campaign_id)
            ->orderBy('campaign_messages.sent_at', 'desc')
            ->first();

        return $lastMessage ? $lastMessage->sent_at : null;
    }

    public function getTotalMessagesSent(): int
    {
        return $this->getUsageCount();
    }
}
