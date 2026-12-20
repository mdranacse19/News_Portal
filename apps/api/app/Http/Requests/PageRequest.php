<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesTranslations;
use App\Models\Page;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class PageRequest extends FormRequest
{
    use ValidatesTranslations;

    public function authorize(): bool
    {
        $page = $this->page();

        return $page ? Gate::allows('update', $page) : Gate::allows('create', Page::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'is_active' => ['boolean'],
            'show_in_footer' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            ...$this->translationRules([
                'title' => ['string', 'max:190'],
                'body' => ['string', 'max:100000'],
                'seo_description' => ['string', 'max:500'],
            ], 'title'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->translationAttributes('title', 'Title');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->translationMessages('title', 'Title');
    }

    public function page(): ?Page
    {
        $page = $this->route('page');

        return $page instanceof Page ? $page : null;
    }
}
