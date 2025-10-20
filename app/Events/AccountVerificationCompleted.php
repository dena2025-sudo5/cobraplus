<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AccountVerificationCompleted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public User $user;
    public array $metadata;

    /**
     * Create a new event instance.
     */
    public function __construct(User $user, array $metadata = [])
    {
        $this->user = $user;
        $this->metadata = array_merge([
            'completed_at' => now(),
            'whatsapp_verified_at' => $user->whatsapp_verified_at,
            'email_verified_at' => $user->email_verified_at,
        ], $metadata);
    }

    /**
     * Get the user that completed verification.
     */
    public function getUser(): User
    {
        return $this->user;
    }

    /**
     * Get event metadata.
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }
}