<?php

namespace App\Http\Resources\V1;

use App\Models\Advertisement;
use App\Models\Banner;

/**
 * Banners (house promos) and advertisements for a placement.
 */
class AdPayload
{
    /**
     * @return array<string, mixed>
     */
    public static function banner(Banner $banner, string $locale): array
    {
        return [
            'id' => $banner->id,
            'placement' => $banner->placement->value,
            'title' => $banner->title,
            'image' => MediaPayload::image($banner->media, $locale),
            'link_url' => $banner->link_url,
            'open_in_new_tab' => $banner->open_in_new_tab,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function advertisement(Advertisement $ad, string $locale): array
    {
        return [
            'id' => $ad->id,
            'placement' => $ad->placement->value,
            'type' => $ad->type,
            'name' => $ad->name,
            'device' => $ad->device,
            'image' => $ad->type === 'image' ? MediaPayload::image($ad->media, $locale) : null,
            'link_url' => $ad->type === 'image' ? $ad->link_url : null,
            'html' => $ad->type === 'html' ? $ad->html_code : null,
            'adsense_slot' => $ad->type === 'adsense' ? $ad->adsense_slot : null,
        ];
    }
}
