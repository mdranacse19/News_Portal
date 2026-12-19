<?php

namespace App\Http\Requests\Ai;

use App\Support\Locales;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The story an AI suggestion is based on: headlines, summary, SEO and tags.
 */
class StoryRequest extends FormRequest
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
            'title' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:600'],
            'body' => ['nullable', 'string', 'max:300000', 'required_without:title'],
        ];
    }

    /**
     * @return array{title: ?string, summary: ?string, body: ?string}
     */
    public function story(): array
    {
        return [
            'title' => $this->string('title')->value() ?: null,
            'summary' => $this->string('summary')->value() ?: null,
            'body' => $this->string('body')->value() ?: null,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['body.required_without' => 'Write a headline or some of the story first.'];
    }
}
