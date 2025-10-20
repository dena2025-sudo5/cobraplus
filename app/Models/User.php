<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'status',
        'current_team_id',
        'last_login_at',
        'email_verified_at',
        'whatsapp_verified_at',
        'verification_status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'whatsapp_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
        ];
    }

    // Relacionamentos
    public function currentTeam()
    {
        return $this->belongsTo(Team::class, 'current_team_id');
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class, 'user_role')
                    ->withPivot('role_id')
                    ->withTimestamps();
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_role')
                    ->withPivot('team_id')
                    ->withTimestamps();
    }

    public function teamSubscriptions()
    {
        return $this->hasManyThrough(
            TeamSubscription::class,
            Team::class,
            'id', // Foreign key on teams table
            'team_id', // Foreign key on team_subscriptions table
            'current_team_id', // Local key on users table
            'id' // Local key on teams table
        );
    }

    // Métodos de permissão
    public function hasRole(string $role, ?Team $team = null): bool
    {
        $team = $team ?? $this->currentTeam;
        if (!$team) return false;

        return $this->roles()
                   ->where('user_role.team_id', $team->id)
                   ->where('slug', $role)
                   ->exists();
    }

    public function hasPermission(string $permission, ?Team $team = null): bool
    {
        $team = $team ?? $this->currentTeam;
        if (!$team) return false;

        return $this->roles()
                   ->where('user_role.team_id', $team->id)
                   ->whereHas('permissions', function ($query) use ($permission) {
                       $query->where('slug', $permission);
                   })
                   ->exists();
    }

    public function assignRole(Role $role, Team $team): void
    {
        // Verificar se a role já existe para evitar duplicação
        $exists = $this->roles()
            ->where('role_id', $role->id)
            ->where('user_role.team_id', $team->id)
            ->exists();
            
        if (!$exists) {
            $this->roles()->attach($role->id, ['team_id' => $team->id]);
        }
    }

    public function removeRole(Role $role, Team $team): void
    {
        $this->roles()->wherePivot('team_id', $team->id)->detach($role->id);
    }

    public function switchTeam(Team $team): bool
    {
        if ($this->teams->contains($team)) {
            $this->current_team_id = $team->id;
            $this->save();
            return true;
        }
        return false;
    }

    public function hasTeamPermission(?Team $team, string $permission): bool
    {
        return $this->hasPermission($permission, $team);
    }

    public function belongsToTeam(Team $team): bool
    {
        return $this->teams->contains($team);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function updateLastLogin(): void
    {
        $this->update(['last_login_at' => now()]);
    }

    /**
     * Relacionamento com códigos de verificação
     */
    public function verificationCodes()
    {
        return $this->hasMany(VerificationCode::class);
    }

    /**
     * Verifica se usuário completou verificação
     */
    public function isFullyVerified(): bool
    {
        return $this->verification_status === 'verified' &&
               !is_null($this->email_verified_at);
    }

    /**
     * Verifica se usuário tem WhatsApp verificado
     */
    public function hasWhatsAppVerified(): bool
    {
        return in_array($this->verification_status, ['email_pending', 'verified']);
    }

    /**
     * Mark the given user's email as verified.
     */
    public function markEmailAsVerified()
    {
        // Marcar email como verificado
        $this->email_verified_at = now();
        
        // Se WhatsApp já foi verificado, completar verificação
        if ($this->whatsapp_verified_at && $this->verification_status === 'email_pending') {
            $this->verification_status = 'verified';
        }
        
        return $this->save();
    }

    /**
     * Send the email verification notification.
     * 
     * SOLUÇÃO FINAL ROBUSTA: Controle baseado em regras de negócio
     * - Email só é enviado se WhatsApp JÁ foi verificado (verification_status = 'email_pending')
     * - Bloqueia TODAS as tentativas antes da verificação do WhatsApp
     * - Funciona para registro, reenvios, e qualquer outra chamada
     *
     * @return void
     */
    public function sendEmailVerificationNotification()
    {
        // REGRA DE NEGÓCIO DEFINITIVA: Email só após WhatsApp verificado
        if ($this->verification_status !== 'email_pending') {
            \Log::info('User::sendEmailVerificationNotification: Envio bloqueado - WhatsApp não verificado', [
                'user_id' => $this->id,
                'verification_status' => $this->verification_status,
                'required_status' => 'email_pending',
                'reason' => 'whatsapp_verification_required'
            ]);
            return; // BLOQUEAR - WhatsApp deve ser verificado primeiro
        }
        
        // Verificar se email já foi verificado
        if (!is_null($this->email_verified_at)) {
            \Log::info('User::sendEmailVerificationNotification: Email já verificado', [
                'user_id' => $this->id,
                'email_verified_at' => $this->email_verified_at->toISOString()
            ]);
            return; // Email já foi verificado
        }
        
        // PERMITIR envio - todas as condições atendidas
        \Log::info('User::sendEmailVerificationNotification: Enviando email após WhatsApp verificado', [
            'user_id' => $this->id,
            'verification_status' => $this->verification_status,
            'context' => 'post_whatsapp_verification'
        ]);
        
        $this->notify(new \App\Notifications\VerifyEmailNotification);
    }
}
