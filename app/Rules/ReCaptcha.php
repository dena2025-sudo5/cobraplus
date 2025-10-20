<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\SystemConfiguration;

class ReCaptcha implements ValidationRule
{
    private float $minScore;
    private ?string $expectedAction;
    
    public function __construct(float $minScore = 0.5, ?string $expectedAction = null)
    {
        $this->minScore = $minScore;
        $this->expectedAction = $expectedAction;
    }
    
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $enabled = SystemConfiguration::getForTeam(1, 'google_recaptcha_enabled', false);
        if (!$enabled) {
            return;
        }
        
        $secretKey = SystemConfiguration::getForTeam(1, 'google_recaptcha_secret_key');
        $version = SystemConfiguration::getForTeam(1, 'google_recaptcha_version', 'v3');
        
        if (!$secretKey) {
            $fail('Google reCAPTCHA não está configurado.');
            return;
        }
        
        if (!$value) {
            $fail('Token reCAPTCHA é obrigatório.');
            return;
        }
        
        try {
            $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $secretKey,
                'response' => $value,
                'remoteip' => request()->ip()
            ]);
            
            if (!$response->successful()) {
                Log::error('Erro na comunicação com API do reCAPTCHA', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                $fail('Erro ao verificar reCAPTCHA. Tente novamente.');
                return;
            }
            
            $data = $response->json();
            
            if (!isset($data['success'])) {
                Log::error('Resposta inválida da API do reCAPTCHA', ['response' => $data]);
                $fail('Erro na validação reCAPTCHA.');
                return;
            }
            
            if (!$data['success']) {
                $errorCodes = $data['error-codes'] ?? [];
                Log::warning('Verificação reCAPTCHA falhou', [
                    'error_codes' => $errorCodes,
                    'version' => $version
                ]);
                $fail('Verificação reCAPTCHA falhou. Por favor, tente novamente.');
                return;
            }
            
            // Validação de hostname para prevenir replay attacks
            if (isset($data['hostname'])) {
                $expectedHostname = request()->getHost();
                if ($data['hostname'] !== $expectedHostname) {
                    Log::warning('Hostname inválido na resposta do reCAPTCHA', [
                        'expected' => $expectedHostname,
                        'received' => $data['hostname']
                    ]);
                    $fail('Verificação reCAPTCHA inválida.');
                    return;
                }
            }
            
            // Validações específicas para reCAPTCHA v3
            if ($version === 'v3') {
                // Verificar score
                if (isset($data['score'])) {
                    if ($data['score'] < $this->minScore) {
                        Log::warning('Score reCAPTCHA abaixo do mínimo', [
                            'score' => $data['score'],
                            'min_score' => $this->minScore
                        ]);
                        $fail('Score reCAPTCHA muito baixo. Tente novamente.');
                        return;
                    }
                } else {
                    Log::warning('Score não presente na resposta do reCAPTCHA v3');
                }
                
                // Verificar action se especificado
                if ($this->expectedAction && isset($data['action'])) {
                    if ($data['action'] !== $this->expectedAction) {
                        Log::warning('Action reCAPTCHA inválida', [
                            'expected' => $this->expectedAction,
                            'received' => $data['action']
                        ]);
                        $fail('Ação reCAPTCHA inválida.');
                        return;
                    }
                }
            }
            
            // Para reCAPTCHA v2, apenas a verificação de success é suficiente
            // (já validado acima)
            
        } catch (\Exception $e) {
            Log::error('Erro na validação reCAPTCHA', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            $fail('Erro interno na validação reCAPTCHA.');
        }
    }
}
