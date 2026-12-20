<?php

namespace App\Http\Requests;

use App\Enums\ArticleStatus;
use App\Enums\MediaType;
use App\Enums\VideoProvider;
use App\Http\Requests\Concerns\ValidatesTranslations;
use App\Models\Article;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ArticleRequest extends FormRequest
{
    use ValidatesTranslations;

    public function authorize(): bool
    {
        $article = $this->article();

        return $article ? Gate::allows('update', $article) : Gate::allows('create', Article::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $actor */
        $actor = $this->user();

        return [
            'status' => ['required', Rule::enum(ArticleStatus::class)],
            'publish_at' => ['nullable', 'date', 'required_if:status,'.ArticleStatus::SCHEDULED->value],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'author_id' => ['nullable', 'integer', Rule::exists('authors', 'id')],
            'tag_ids' => ['nullable', 'array', 'max:20'],
            'tag_ids.*' => ['integer', Rule::exists('tags', 'id')],
            'new_tags' => [Rule::prohibitedIf(! $actor->can('tag_create')), 'nullable', 'array', 'max:10'],
            'new_tags.*' => ['string', 'max:80'],
            'is_featured' => ['boolean'],
            'is_breaking' => ['boolean'],
            'featured_media_id' => ['nullable', 'integer', Rule::exists('media_files', 'id')->where('type', MediaType::IMAGE->value)],
            'video_url' => [
                'nullable',
                'url:http,https',
                'max:500',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && VideoProvider::parse($value) === null) {
                        $fail('Use a YouTube or Facebook video link.');
                    }
                },
            ],
            'video_media_id' => ['nullable', 'integer', Rule::exists('media_files', 'id')->where('type', MediaType::VIDEO->value)],
            'review_note' => ['nullable', 'string', 'max:2000'],
            'apply_pending' => ['nullable', 'boolean'],
            ...$this->translationRules([
                'title' => ['string', 'max:255'],
                'kicker' => ['string', 'max:80'],
                'summary' => ['string', 'max:600'],
                'body' => ['string', 'max:300000'],
                'seo_title' => ['string', 'max:70'],
                'seo_description' => ['string', 'max:170'],
            ], 'title'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->translationAttributes('title', 'Headline');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->translationMessages('title', 'Headline');
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $to = ArticleStatus::tryFrom((string) $this->input('status'));

                if ($to === null) {
                    return;
                }

                $from = $this->article()->status ?? ArticleStatus::DRAFT;

                if (! $from->canTransitionTo($to)) {
                    $validator->errors()->add('status', "A {$from->label()} article cannot move to {$to->label()}.");

                    return;
                }

                if (ArticleStatus::transitionNeedsPublishRight($from, $to) && Gate::denies('publish', Article::class)) {
                    $validator->errors()->add('status', 'You do not have permission to publish, schedule or archive articles.');
                }

                if ($to === ArticleStatus::SCHEDULED && $this->date('publish_at')?->isPast()) {
                    $validator->errors()->add('publish_at', 'Choose a time in the future to schedule the article.');
                }
            },
        ];
    }

    public function article(): ?Article
    {
        $article = $this->route('article');

        return $article instanceof Article ? $article : null;
    }
}
