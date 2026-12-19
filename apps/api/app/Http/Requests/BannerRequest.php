<?php

namespace App\Http\Requests;

use App\Enums\AdPlacement;
use App\Enums\MediaType;
use App\Models\Banner;
use App\Support\Locales;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $banner = $this->route('banner');

        return $banner instanceof Banner ? Gate::allows('update', $banner) : Gate::allows('create', Banner::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:190'],
            'placement' => ['required', Rule::enum(AdPlacement::class)],
            'media_file_id' => ['required', 'integer', Rule::exists('media_files', 'id')->where('type', MediaType::IMAGE->value)],
            'link_url' => ['nullable', 'url:http,https', 'max:2048'],
            'open_in_new_tab' => ['boolean'],
            'locale' => ['nullable', Rule::in(Locales::all())],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['media_file_id' => 'image', 'link_url' => 'link'];
    }
}
