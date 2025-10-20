<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Sale;

class SalePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('sales.index');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Sale $sale): bool
    {
        return $user->hasPermission('sales.show') && 
               $user->current_team_id === $sale->team_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('sales.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Sale $sale): bool
    {
        return $user->hasPermission('sales.edit') && 
               $user->current_team_id === $sale->team_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Sale $sale): bool
    {
        return $user->hasPermission('sales.cancel') && 
               $user->current_team_id === $sale->team_id;
    }

    /**
     * Determine whether the user can cancel the model.
     */
    public function cancel(User $user, Sale $sale): bool
    {
        return $user->hasPermission('sales.cancel') && 
               $user->current_team_id === $sale->team_id;
    }
}
