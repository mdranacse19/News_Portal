<?php

namespace App\Http\Requests;

use App\Enums\MediaType;
use App\Http\Requests\Concerns\ValidatesTranslations;
use App\Models\Author;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AuthorRequest extends FormRequest
{
    use ValidatesTranslations;

    public function authorize(): bool
    {
        $author = $this->author();

        return $author ? Gate::allows('update', $author) : Gate::allows('create', Author::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id'), Rule::unique('authors', 'user_id')->ignore($this->author()?->id)],
            'photo_media_id' => ['nullable', 'integer', Rule::exists('media_files', 'id')->where('type', MediaType::IMAGE->value)],
            'email' => ['nullable', 'email', 'max:190'],
            'is_active' => ['boolean'],
            'social' => ['nullable', 'array'],
            ...$this->translationRules([
                'name' => ['string', 'max:120'],
                'designation' => ['string', 'max:120'],
                'bio' => ['string', 'max:2000'],
            ], 'name'),
        ];

        foreach (Author::SOCIAL_NETWORKS as $network) {
            $rules["social.{$network}"] = ['nullable', 'url:http,https', 'max:255'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->translationAttributes('name', 'Name');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->translationMessages('name', 'Name');
    }

    public function author(): ?Author
    {
        $author = $this->route('author');

        return $author instanceof Author ? $author : null;
    }
}
