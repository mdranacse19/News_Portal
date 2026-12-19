<?php

namespace App\Http\Requests\Ai;

use App\Support\Locales;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TranslateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from' => ['required', 'string', Rule::in(Locales::all())],
            'to' => ['required', 'string', Rule::in(Locales::all()), 'different:from'],
            'fields' => ['required', 'array'],
            'fields.title' => ['nullable', 'string', 'max:255', 'required_without:fields.body'],
            'fields.kicker' => ['nullable', 'string', 'max:80'],
            'fields.summary' => ['nullable', 'string', 'max:600'],
            'fields.body' => ['nullable', 'string', 'max:300000'],
            'fields.seo_title' => ['nullable', 'string', 'max:70'],
            'fields.seo_description' => ['nullable', 'string', 'max:170'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['fields.title.required_without' => 'There is nothing to translate yet.'];
    }
}
