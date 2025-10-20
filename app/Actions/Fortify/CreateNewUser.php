<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Models\Team;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\TeamSubscription;
use App\Services\PlanContext;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        // Criar regras de validação
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', 'string', 'regex:/^\+?[1-9]\d{10,14}$/', 'unique:users'],
            'password' => $this->passwordRules(),
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ];
        
        // Adicionar validação reCAPTCHA se estiver habilitado
        $recaptchaEnabled = \App\Models\SystemConfiguration::getForTeam(1, 'google_recaptcha_enabled', false);
        if ($recaptchaEnabled) {
            $rules['recaptcha_token'] = [new \App\Rules\ReCaptcha(0.5, 'register')];
        }
        
        Validator::make($input, $rules)->validate();

        return DB::transaction(function () use ($input) {
            // Criar o tenant (team) primeiro
            $team = Team::create([
                'name' => $input['name'] . ' - Empresa',
                'slug' => \Illuminate\Support\Str::slug($input['name'] . '-' . time()),
                'email' => $input['email'],
                'status' => 'active',
                'trial_ends_at' => Carbon::now()->addDays(7), // 7 dias de trial
            ]);

            // Criar o usuário com status pending_verification
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'phone' => $input['phone'],
                'password' => Hash::make($input['password']),
                'current_team_id' => $team->id,
                'status' => 'active',
                'verification_status' => 'unverified',
            ]);

            // Associar o usuário ao team com role de Admin
            $adminRole = Role::where('slug', 'admin')->first();
            if ($adminRole) {
                $user->assignRole($adminRole, $team);
            }

            // Atribuir plano Trial automaticamente
            $trialPlan = SubscriptionPlan::where('plan_code', 'trial')->where('status', 'active')->first();
            if ($trialPlan) {
                $subscription = TeamSubscription::firstOrCreate(
                    [
                        'team_id' => $team->id,
                    ],
                    [
                        'plan_id' => $trialPlan->id,
                        'starts_at' => Carbon::now(),
                        'ends_at' => Carbon::now()->addDays(7),
                        'status' => 'trial',
                        'payment_data' => null,
                    ]
                );

                // Limpar cache do plano
                app(PlanContext::class)->clearPlanCache($team);

                Log::info('CreateNewUser: Trial subscription criado', [
                    'team_id' => $team->id,
                    'plan_id' => $trialPlan->id,
                    'plan_name' => $trialPlan->name,
                    'ends_at' => Carbon::now()->addDays(7)->toDateTimeString(),
                ]);
            } else {
                Log::warning('CreateNewUser: Plano Trial não encontrado', [
                    'team_id' => $team->id,
                ]);
            }

            // Iniciar processo de verificação via WhatsApp
            try {
                $verificationService = app(\App\Services\AccountVerificationService::class);
                $verificationService->initiateForNewUser($user);
            } catch (\Exception $e) {
                Log::error('CreateNewUser: Erro ao iniciar verificação', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage()
                ]);
                // Não falhar o registro, apenas logar o erro
            }

            return $user;
        });
    }
}
