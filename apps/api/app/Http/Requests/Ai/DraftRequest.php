<?php

namespace App\Http\Requests\Ai;

use App\Ai\Agents\DraftAgent;
use App\Support\Locales;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DraftRequest extends FormRequest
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
            'notes' => ['required', 'string', 'min:30', 'max:20000'],
            'length' => ['required', 'string', Rule::in(array_keys(DraftAgent::LENGTHS))],
        ];
    }
}
