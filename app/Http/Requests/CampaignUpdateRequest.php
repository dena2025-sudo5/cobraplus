<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Services\CampaignBusinessRules;

class CampaignUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'campaign_type' => ['sometimes', 'required', 'string', 'in:' . implode(',', CampaignBusinessRules::VALID_CAMPAIGN_TYPES)],
            'trigger_type' => ['sometimes', 'required', 'string', 'in:' . implode(',', CampaignBusinessRules::VALID_TRIGGER_TYPES)],
            'trigger_days' => ['nullable', 'integer', 'min:' . CampaignBusinessRules::TRIGGER_DAYS_MIN, 'max:' . CampaignBusinessRules::TRIGGER_DAYS_MAX],
            'trigger_time' => ['nullable', 'date_format:H:i'],
            'max_attempts' => ['sometimes', 'required', 'integer', 'min:' . CampaignBusinessRules::MAX_ATTEMPTS_MIN, 'max:' . CampaignBusinessRules::MAX_ATTEMPTS_MAX],
            'interval_hours' => ['sometimes', 'required', 'integer', 'min:' . CampaignBusinessRules::INTERVAL_HOURS_MIN, 'max:' . CampaignBusinessRules::INTERVAL_HOURS_MAX],
            'active' => ['boolean'],
            
            'templates' => ['sometimes', 'required', 'array', 'min:1'],
            'templates.*.id' => ['nullable', 'integer', 'exists:campaign_templates,id'],
            'templates.*.attempt_number' => ['required', 'integer', 'min:1'],
            'templates.*.message_type' => ['required', 'string', 'in:' . implode(',', CampaignBusinessRules::VALID_MESSAGE_TYPES)],
            'templates.*.message_content' => ['required', 'string', 'max:4096'],
            'templates.*.media_path' => ['nullable', 'string', 'max:500'],
            'templates.*._delete' => ['boolean'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $campaign = $this->route('campaign');
            if (!$campaign) {
                return;
            }
            
            $hasTemplatesInRequest = $this->has('templates');
            $hasMaxAttemptsInRequest = $this->has('max_attempts');
            
            $newMaxAttempts = $this->input('max_attempts', $campaign->max_attempts);
            $currentMaxAttempts = $campaign->max_attempts;
            
            $currentTemplatesMap = $campaign->templates()
                ->get(['id', 'attempt_number'])
                ->mapWithKeys(fn($t) => [$t['id'] => $t['attempt_number']]);
            
            $finalAttemptNumbers = collect();
            
            if ($hasTemplatesInRequest) {
                $requestTemplates = collect($this->input('templates', []));
                
                foreach ($currentTemplatesMap as $id => $attemptNumber) {
                    $requestTemplate = $requestTemplates->firstWhere('id', $id);
                    
                    if (!$requestTemplate) {
                        $finalAttemptNumbers->push($attemptNumber);
                    } elseif (empty($requestTemplate['_delete'])) {
                        $finalAttemptNumbers->push($requestTemplate['attempt_number']);
                    }
                }
                
                $newTemplates = $requestTemplates
                    ->whereNull('id')
                    ->reject(fn($t) => !empty($t['_delete']))
                    ->pluck('attempt_number');
                
                $finalAttemptNumbers = $finalAttemptNumbers->concat($newTemplates);
            } else {
                $finalAttemptNumbers = $currentTemplatesMap->values();
            }
            
            $shouldValidate = $hasTemplatesInRequest || ($hasMaxAttemptsInRequest && $newMaxAttempts > $currentMaxAttempts);
            
            if ($shouldValidate) {
                $templateValidation = CampaignBusinessRules::validateTemplateCoverage(
                    $newMaxAttempts,
                    $finalAttemptNumbers->map(fn($a) => ['attempt_number' => $a])->values()->toArray()
                );
                
                if (!$templateValidation['valid']) {
                    $field = $hasTemplatesInRequest ? 'templates' : 'max_attempts';
                    foreach ($templateValidation['errors'] as $error) {
                        $validator->errors()->add($field, $error);
                    }
                }
            }
            
            $triggerType = $this->input('trigger_type', $campaign->trigger_type);
            $triggerTime = $this->input('trigger_time', $campaign->trigger_time);
            $triggerDays = $this->input('trigger_days', $campaign->trigger_days);
            
            if ($triggerType === 'agendado' && empty($triggerTime)) {
                $validator->errors()->add('trigger_time', 'Campo obrigatório quando trigger_type é "agendado"');
            }
            
            if (in_array($triggerType, ['vencimento', 'atraso']) && is_null($triggerDays)) {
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
