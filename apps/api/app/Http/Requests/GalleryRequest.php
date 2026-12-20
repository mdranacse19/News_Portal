<?php

namespace App\Http\Requests;

use App\Enums\MediaType;
use App\Enums\VideoProvider;
use App\Http\Requests\Concerns\ValidatesTranslations;
use App\Models\Gallery;
use App\Models\MediaFile;
use App\Support\Locales;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GalleryRequest extends FormRequest
{
    use ValidatesTranslations;

    public const MAX_ITEMS = 200;

    public function authorize(): bool
    {
        $gallery = $this->gallery();

        return $gallery
            ? Gate::allows('update', $gallery)
            : in_array($this->input('type'), [Gallery::TYPE_PHOTO, Gallery::TYPE_VIDEO], true) && Gate::allows('create', [Gallery::class, $this->input('type')]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'type' => $this->gallery() ? ['prohibited'] : ['required', Rule::in([Gallery::TYPE_PHOTO, Gallery::TYPE_VIDEO])],
            'cover_media_id' => ['nullable', 'integer', Rule::exists('media_files', 'id')->where('type', MediaType::IMAGE->value)],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['boolean'],
            'items' => ['array', 'max:'.self::MAX_ITEMS],
            'items.*.media_file_id' => ['nullable', 'integer', Rule::exists('media_files', 'id')],
            'items.*.video_url' => ['nullable', 'url:http,https', 'max:255'],
            ...$this->translationRules([
                'title' => ['string', 'max:190'],
                'description' => ['string', 'max:2000'],
            ], 'title'),
        ];

        foreach (Locales::all() as $locale) {
            $rules["items.*.caption.{$locale}"] = ['nullable', 'string', 'max:500'];
        }

        return $rules;
    }

    /**
     * Photo galleries take images; video galleries take a YouTube / Facebook
     * link or an uploaded video.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $type = $this->galleryType();
            $mediaTypes = MediaFile::query()
                ->whereKey(collect((array) $this->input('items', []))->pluck('media_file_id')->filter()->all())
                ->pluck('type', 'id');

            foreach ((array) $this->input('items', []) as $index => $item) {
                $media = $item['media_file_id'] ?? null;
                $url = $item['video_url'] ?? null;
                $mediaType = $media ? $mediaTypes[$media] ?? null : null;
                $mediaType = $mediaType instanceof MediaType ? $mediaType->value : $mediaType;

                if ($type === Gallery::TYPE_PHOTO && $mediaType !== MediaType::IMAGE->value) {
                    $validator->errors()->add("items.{$index}", 'Each photo needs an image from the media library.');
                }

                if ($type === Gallery::TYPE_VIDEO && blank($url) && $mediaType !== MediaType::VIDEO->value) {
                    $validator->errors()->add("items.{$index}", 'Add a YouTube / Facebook link or an uploaded video.');
                }

                if ($type === Gallery::TYPE_VIDEO && filled($url) && VideoProvider::parse($url) === null) {
                    $validator->errors()->add("items.{$index}.video_url", 'Use a YouTube or Facebook video link.');
                }
            }
        }];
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

    public function gallery(): ?Gallery
    {
        $gallery = $this->route('gallery');

        return $gallery instanceof Gallery ? $gallery : null;
    }

    public function galleryType(): string
    {
        return $this->gallery()->type ?? (string) $this->input('type');
    }

    /**
     * Items in the order given, ready for `gallery_items`.
     *
     * @return list<array<string, mixed>>
     */
    public function items(): array
    {
        $items = [];
        $validated = (array) ($this->validated('items') ?? []);

        // validated() rebuilds nested arrays field by field, so keys can come back out of order.
        ksort($validated);

        foreach (array_values($validated) as $position => $item) {
            $video = $this->galleryType() === Gallery::TYPE_VIDEO ? VideoProvider::parse($item['video_url'] ?? null) : null;
            $caption = array_filter((array) ($item['caption'] ?? []), fn (mixed $text) => filled($text));

            $items[] = [
                'media_file_id' => $video ? null : ($item['media_file_id'] ?? null),
                'video_url' => $video ? trim((string) $item['video_url']) : null,
                'video_provider' => $video['provider'] ?? null,
                'video_id' => $video['id'] ?? null,
                'caption' => $caption ?: null,
                'sort_order' => $position,
            ];
        }

        return $items;
    }
}
