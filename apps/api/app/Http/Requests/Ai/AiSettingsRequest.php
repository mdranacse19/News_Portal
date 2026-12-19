<?php

namespace App\Http\Requests\Ai;

use App\Services\Ai\AiSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('ai_assistant_manage') === true;
    }

    /**
     * @return array<string, list<ValidationRule|string>>
     */
    public function rules(): array
    {
        $providers = array_keys(AiSettings::PROVIDERS);

        return [
            'enabled' => ['required', 'boolean'],
            'provider' => ['required', Rule::in($providers)],
            'model' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9._:\/-]*$/'],
            'failover' => ['nullable', 'array', 'max:'.count($providers)],
            'failover.*' => ['string', 'distinct', Rule::in($providers), 'different:provider'],
            'timeout' => ['required', 'integer', 'between:10,180'],
            'max_input_chars' => ['required', 'integer', 'between:1000,50000'],
            'per_minute' => ['required', 'integer', 'between:1,120'],
            'daily_limit' => ['required', 'integer', 'between:0,5000'],
            'tools' => ['nullable', 'array'],
            'tools.*' => ['string', 'distinct', Rule::in(array_keys(AiSettings::TOOLS))],
            'style_notes' => ['nullable', 'string', 'max:'.AiSettings::STYLE_NOTES_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'model.regex' => 'The model name may only contain letters, numbers and . _ : / -',
            'failover.*.different' => 'A backup provider must differ from the main provider.',
        ];
    }
}
