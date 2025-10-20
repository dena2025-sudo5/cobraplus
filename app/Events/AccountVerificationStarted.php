<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AccountVerificationStarted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public User $user;
    public string $channel;
    public array $metadata;

    /**
     * Create a new event instance.
     */
    public function __construct(User $user, string $channel, array $metadata = [])
    {
        $this->user = $user;
        $this->channel = $channel;
        $this->metadata = $metadata;
    }
}