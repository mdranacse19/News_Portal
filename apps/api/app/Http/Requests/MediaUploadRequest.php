<?php

namespace App\Http\Requests;

use App\Enums\MediaType;
use App\Models\MediaFile;
use App\Support\Locales;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class MediaUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', MediaFile::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $media = config('news.media');
        $extensions = [...$media['image_mimes'], ...$media['video_mimes'], ...$media['document_mimes']];

        $rules = [
            'file' => [
                'required',
                'file',
                'mimes:'.implode(',', $extensions),
                'max:'.max($media['max_upload_kb'], $media['max_video_upload_kb']),
                function (string $attribute, mixed $value, Closure $fail) use ($media): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }

                    $type = MediaType::fromExtension(strtolower($value->getClientOriginalExtension()));
                    $limit = $type === MediaType::VIDEO ? $media['max_video_upload_kb'] : $media['max_upload_kb'];

                    if ($value->getSize() > $limit * 1024) {
                        $fail("The file may not be larger than {$limit} KB.");
                    }
                },
            ],
            'credit' => ['nullable', 'string', 'max:150'],
        ];

        foreach (Locales::all() as $locale) {
            $rules["alt.{$locale}"] = ['nullable', 'string', 'max:255'];
            $rules["caption.{$locale}"] = ['nullable', 'string', 'max:500'];
        }

        return $rules;
    }
}
