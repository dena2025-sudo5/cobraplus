<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\ReCaptcha;
use App\Models\SystemConfiguration;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
        
        // Adicionar validação reCAPTCHA se estiver habilitado
        $recaptchaEnabled = SystemConfiguration::getForTeam(1, 'google_recaptcha_enabled', false);
        if ($recaptchaEnabled) {
            $rules['recaptcha_token'] = [new ReCaptcha(0.5, 'login')];
        }
        
        return $rules;
    }
}
