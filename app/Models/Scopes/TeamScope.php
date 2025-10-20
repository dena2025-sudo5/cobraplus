<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Global Scope para garantir isolamento de dados entre teams (multi-tenancy)
 * 
 * Este scope automaticamente filtra todas as queries para incluir apenas
 * registros do team atual do usuário autenticado, prevenindo vazamento
 * de dados entre diferentes teams.
 */
class TeamScope implements Scope
{
    /**
     * Aplicar o scope na query do Eloquent
     */
    public function apply(Builder $builder, Model $model): void
    {
        // Verificar se existe usuário autenticado com team atual
        if (Auth::check() && Auth::user()->currentTeam) {
            $builder->where($model->getTable() . '.team_id', Auth::user()->currentTeam->id);
        }
    }
}
