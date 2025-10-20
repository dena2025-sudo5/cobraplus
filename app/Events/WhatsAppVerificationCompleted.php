<?php

namespace App\Events;

use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WhatsAppVerificationCompleted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public User $user;
    public VerificationCode $verificationCode;
    public array $metadata;

    /**
     * Create a new event instance.
     */
    public function __construct(User $user, VerificationCode $verificationCode, array $metadata = [])
    {
        $this->user = $user;
        $this->verificationCode = $verificationCode;
        $this->metadata = $metadata;
    }
}