<?php

namespace App\Http\Requests;

use App\Enums\AdPlacement;
use App\Enums\MediaType;
use App\Models\Advertisement;
use App\Support\Locales;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AdvertisementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ad = $this->route('advertisement');

        return $ad instanceof Advertisement ? Gate::allows('update', $ad) : Gate::allows('create', Advertisement::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'placement' => ['required', Rule::enum(AdPlacement::class)],
            'type' => ['required', Rule::in(Advertisement::TYPES)],
            'media_file_id' => ['nullable', 'required_if:type,image', 'integer', Rule::exists('media_files', 'id')->where('type', MediaType::IMAGE->value)],
            'link_url' => ['nullable', 'required_if:type,image', 'url:http,https', 'max:2048'],
            'html_code' => ['nullable', 'required_if:type,html', 'string', 'max:20000'],
            'adsense_slot' => ['nullable', 'required_if:type,adsense', 'string', 'regex:/^\d{6,20}$/'],
            'locale' => ['nullable', Rule::in(Locales::all())],
            'device' => ['required', Rule::in(Advertisement::DEVICES)],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['boolean'],
            'priority' => ['integer', 'min:0', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'media_file_id' => 'image',
            'link_url' => 'link',
            'html_code' => 'HTML / script code',
            'adsense_slot' => 'AdSense slot ID',
        ];
    }

    /**
     * Only the fields that belong to the chosen type are stored.
     *
     * @return array<string, mixed>
     */
    public function attributesForType(): array
    {
        $data = $this->safe()->except(['media_file_id', 'link_url', 'html_code', 'adsense_slot']);
        $type = $this->validated('type');

        return [
            ...$data,
            'media_file_id' => $type === 'image' ? $this->validated('media_file_id') : null,
            'link_url' => $type === 'image' ? $this->validated('link_url') : null,
            'html_code' => $type === 'html' ? $this->validated('html_code') : null,
            'adsense_slot' => $type === 'adsense' ? $this->validated('adsense_slot') : null,
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
