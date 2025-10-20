<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SupportTicketPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole('super-admin')) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->currentTeam !== null;
    }

    public function view(User $user, SupportTicket $supportTicket): ?bool
    {
        if ($supportTicket->isExternal()) {
            return $user->belongsToTeam($supportTicket->requesterTeam) ? true : null;
        }
        
        return $user->belongsToTeam($supportTicket->team) ? true : null;
    }

    public function create(User $user): bool
    {
        return $user->currentTeam !== null;
    }

    public function update(User $user, SupportTicket $supportTicket): ?bool
    {
        if ($supportTicket->isClosed()) {
            return false;
        }

        if ($supportTicket->isExternal()) {
            return $user->belongsToTeam($supportTicket->requesterTeam) ? true : null;
        }
        
        return $user->belongsToTeam($supportTicket->team) ? true : null;
    }

    public function delete(User $user, SupportTicket $supportTicket): ?bool
    {
        if (!$supportTicket->isOpen()) {
            return false;
        }

        if ($supportTicket->isExternal()) {
            return $user->belongsToTeam($supportTicket->requesterTeam) ? true : null;
        }
        
        return $user->belongsToTeam($supportTicket->team) ? true : null;
    }

    public function addMessage(User $user, SupportTicket $supportTicket): ?bool
    {
        if ($supportTicket->isExternal()) {
            return $user->belongsToTeam($supportTicket->requesterTeam) ? true : null;
        }
        
        return $user->belongsToTeam($supportTicket->team) ? true : null;
    }

    public function viewInternalMessages(User $user, SupportTicket $supportTicket): bool
    {
        if ($user->hasRole('super-admin')) {
            return true;
        }

        if ($supportTicket->isExternal()) {
            return $user->belongsToTeam($supportTicket->team) && 
                   $user->hasTeamPermission($user->currentTeam, 'manage_support');
        }

        return $user->belongsToTeam($supportTicket->team);
    }

    public function assign(User $user, SupportTicket $supportTicket): bool
    {
        return $user->belongsToTeam($supportTicket->team) &&
               $user->hasTeamPermission($user->currentTeam, 'manage_support');
    }

    public function changeStatus(User $user, SupportTicket $supportTicket): bool
    {
        return $user->belongsToTeam($supportTicket->team) &&
               $user->hasTeamPermission($user->currentTeam, 'manage_support');
    }

    public function changePriority(User $user, SupportTicket $supportTicket): bool
    {
        return $user->belongsToTeam($supportTicket->team) &&
               $user->hasTeamPermission($user->currentTeam, 'manage_support');
    }
}
