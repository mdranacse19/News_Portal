<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesTranslations;
use App\Models\Tag;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class TagRequest extends FormRequest
{
    use ValidatesTranslations;

    public function authorize(): bool
    {
        $tag = $this->route('tag');

        return $tag instanceof Tag ? Gate::allows('update', $tag) : Gate::allows('create', Tag::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->translationRules(['name' => ['string', 'max:80']], 'name');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->translationAttributes('name', 'Name');
    }
}
