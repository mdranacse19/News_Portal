<?php

namespace App\Http\Requests;

use App\Enums\LanguageStatus;
use App\Models\Language;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class LanguageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('language') instanceof Language
            ? Gate::allows('language_update')
            : Gate::allows('language_create');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtolower(trim((string) $this->input('code'))),
            'bcp47' => trim((string) $this->input('bcp47')),
            'script' => $this->filled('script') ? ucfirst(strtolower(trim((string) $this->input('script')))) : null,
            'number_system' => $this->filled('number_system') ? strtolower(trim((string) $this->input('number_system'))) : null,
            'fallback_code' => $this->filled('fallback_code') ? (string) $this->input('fallback_code') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $language = $this->route('language');
        $ignore = $language instanceof Language ? $language->id : null;

        return [
            // Lowercase ISO 639 code, optionally with a region ("pt-br"); used as the URL prefix.
            'code' => ['required', 'string', 'max:8', 'regex:/^[a-z]{2,3}(-[a-z0-9]{2,4})?$/', Rule::unique('languages', 'code')->ignore($ignore)],
            'bcp47' => ['required', 'string', 'max:16', 'regex:/^[A-Za-z]{2,3}(-[A-Za-z0-9]{2,8})*$/'],
            'name' => ['required', 'string', 'max:64'],
            'native_name' => ['required', 'string', 'max:64'],
            'direction' => ['required', Rule::in(Language::DIRECTIONS)],
            'script' => ['nullable', 'string', 'size:4', 'alpha'],
            'font_stack' => ['nullable', Rule::in(Language::FONT_STACKS)],
            'number_system' => ['nullable', 'string', 'max:8', 'alpha'],
            'fallback_code' => ['nullable', 'string', 'different:code', Rule::exists('languages', 'code')],
            'status' => ['required', Rule::enum(LanguageStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'bcp47' => 'BCP 47 tag',
            'native_name' => 'native name',
            'font_stack' => 'font',
            'number_system' => 'digits',
            'fallback_code' => 'fallback language',
        ];
    }
}
