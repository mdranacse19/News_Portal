<?php

namespace App\Http\Requests\Ai;

use App\Ai\Agents\RewriteAgent;
use App\Support\Locales;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RewriteRequest extends FormRequest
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
            'locale' => ['required', 'string', Rule::in(Locales::all())],
            'action' => ['required', 'string', Rule::in(RewriteAgent::ACTIONS)],
            'text' => ['required', 'string', 'max:8000'],
            'context' => ['nullable', 'string', 'max:300000'],
        ];
    }
}
