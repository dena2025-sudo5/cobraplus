<?php

namespace App\Policies;

use App\Models\FinancialTransaction;
use App\Models\User;

class FinancialTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasTeamRole($user->currentTeam, 'admin') ||
               $user->hasTeamRole($user->currentTeam, 'manager') ||
               $user->hasTeamRole($user->currentTeam, 'seller');
    }

    public function view(User $user, FinancialTransaction $financial): bool
    {
        return $financial->team_id === $user->currentTeam->id &&
               ($user->hasTeamRole($user->currentTeam, 'admin') ||
                $user->hasTeamRole($user->currentTeam, 'manager') ||
                $user->hasTeamRole($user->currentTeam, 'seller'));
    }

    public function create(User $user): bool
    {
        return $user->hasTeamRole($user->currentTeam, 'admin') ||
               $user->hasTeamRole($user->currentTeam, 'manager') ||
               $user->hasTeamRole($user->currentTeam, 'seller');
    }

    public function update(User $user, FinancialTransaction $financial): bool
    {
        return $financial->team_id === $user->currentTeam->id &&
               ($user->hasTeamRole($user->currentTeam, 'admin') ||
                $user->hasTeamRole($user->currentTeam, 'manager'));
    }

    public function delete(User $user, FinancialTransaction $financial): bool
    {
        return $financial->team_id === $user->currentTeam->id &&
               $user->hasTeamRole($user->currentTeam, 'admin');
    }
}