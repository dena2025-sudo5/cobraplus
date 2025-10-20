<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Services\CampaignBusinessRules;

class CampaignStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'campaign_type' => ['required', 'string', 'in:' . implode(',', CampaignBusinessRules::VALID_CAMPAIGN_TYPES)],
            'trigger_type' => ['required', 'string', 'in:' . implode(',', CampaignBusinessRules::VALID_TRIGGER_TYPES)],
            'trigger_days' => ['nullable', 'integer', 'min:' . CampaignBusinessRules::TRIGGER_DAYS_MIN, 'max:' . CampaignBusinessRules::TRIGGER_DAYS_MAX],
            'trigger_time' => ['nullable', 'date_format:H:i'],
            'max_attempts' => ['required', 'integer', 'min:' . CampaignBusinessRules::MAX_ATTEMPTS_MIN, 'max:' . CampaignBusinessRules::MAX_ATTEMPTS_MAX],
            'interval_hours' => ['required', 'integer', 'min:' . CampaignBusinessRules::INTERVAL_HOURS_MIN, 'max:' . CampaignBusinessRules::INTERVAL_HOURS_MAX],
            'active' => ['boolean'],
            
            'templates' => ['required', 'array', 'min:1'],
            'templates.*.attempt_number' => ['required', 'integer', 'min:1'],
            'templates.*.message_type' => ['required', 'string', 'in:' . implode(',', CampaignBusinessRules::VALID_MESSAGE_TYPES)],
            'templates.*.message_content' => ['required', 'string', 'max:4096'],
            'templates.*.media_path' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $maxAttempts = $this->input('max_attempts', 1);
            $templates = $this->input('templates', []);
            
            $templateValidation = CampaignBusinessRules::validateTemplateCoverage($maxAttempts, $templates);
            
            if (!$templateValidation['valid']) {
                foreach ($templateValidation['errors'] as $error) {
                    $validator->errors()->add('templates', $error);
                }
            }
            
            if ($this->input('trigger_type') === 'agendado' && empty($this->input('trigger_time'))) {
                $validator->errors()->add('trigger_time', 'Campo obrigatório quando trigger_type é "agendado"');
            }
            
            if (in_array($this->input('trigger_type'), ['vencimento', 'atraso']) && is_null($this->input('trigger_days'))) {
                $validator->errors()->add('trigger_days', 'Campo obrigatório quando trigger_type é "vencimento" ou "atraso"');
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nome da campanha é obrigatório',
            'campaign_type.required' => 'Tipo da campanha é obrigatório',
            'campaign_type.in' => 'Tipo de campanha inválido',
            'trigger_type.required' => 'Tipo de gatilho é obrigatório',
            'trigger_type.in' => 'Tipo de gatilho inválido',
            'trigger_days.min' => 'Dias do gatilho deve ser no mínimo ' . CampaignBusinessRules::TRIGGER_DAYS_MIN,
            'trigger_days.max' => 'Dias do gatilho deve ser no máximo ' . CampaignBusinessRules::TRIGGER_DAYS_MAX,
            'max_attempts.required' => 'Número máximo de tentativas é obrigatório',
            'max_attempts.min' => 'Deve ter no mínimo ' . CampaignBusinessRules::MAX_ATTEMPTS_MIN . ' tentativa',
            'max_attempts.max' => 'Deve ter no máximo ' . CampaignBusinessRules::MAX_ATTEMPTS_MAX . ' tentativas',
            'interval_hours.required' => 'Intervalo entre tentativas é obrigatório',
            'interval_hours.min' => 'Intervalo deve ser no mínimo ' . CampaignBusinessRules::INTERVAL_HOURS_MIN . ' hora',
            'interval_hours.max' => 'Intervalo deve ser no máximo ' . CampaignBusinessRules::INTERVAL_HOURS_MAX . ' horas',
            'templates.required' => 'É necessário fornecer pelo menos um template',
            'templates.*.attempt_number.required' => 'Número da tentativa é obrigatório',
            'templates.*.attempt_number.min' => 'Número da tentativa deve ser no mínimo 1',
            'templates.*.message_type.required' => 'Tipo de mensagem é obrigatório',
            'templates.*.message_type.in' => 'Tipo de mensagem inválido',
            'templates.*.message_content.required' => 'Conteúdo da mensagem é obrigatório',
        ];
    }
}
