<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AdPlacement;
use App\Http\Resources\V1\AdPayload;
use App\Models\Advertisement;
use App\Models\Banner;
use App\Services\PublicApi\PublicCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class AdController extends ApiController
{
    private const COUNT_WINDOW_MINUTES = 30;

    /**
     * Live banners and ads for one placement. Schedules (starts_at / ends_at)
     * take effect within the cache TTL.
     */
    public function show(Request $request, string $placement): JsonResponse
    {
        $slot = AdPlacement::tryFrom($placement);

        abort_if($slot === null, 404);

        $locale = $this->locale($request);
        $device = $request->validate([
            'device' => ['nullable', Rule::in(['desktop', 'mobile'])],
        ])['device'] ?? null;

        return $this->cached([PublicCache::ADS], 'ads', [$slot->value, $locale, $device], fn (): array => [
            'data' => [
                'placement' => $slot->value,
                'banners' => Banner::query()
                    ->live($locale)
                    ->where('placement', $slot)
                    ->with('media')
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->map(fn (Banner $banner) => AdPayload::banner($banner, $locale))
                    ->all(),
                'ads' => Advertisement::query()
                    ->live($locale)
                    ->where('placement', $slot)
                    ->when($device, fn (Builder $query) => $query->whereIn('device', ['all', $device]))
                    ->with('media')
                    ->orderByDesc('priority')
                    ->orderBy('id')
                    ->get()
                    ->map(fn (Advertisement $ad) => AdPayload::advertisement($ad, $locale))
                    ->all(),
            ],
            'meta' => ['locale' => $locale, 'device' => $device],
        ]);
    }

    /**
     * Count a seen ad. Repeats from the same visitor within the window are ignored.
     */
    public function impression(Request $request, int $ad): Response
    {
        return $this->count($request, $ad, 'impressions');
    }

    public function click(Request $request, int $ad): Response
    {
        return $this->count($request, $ad, 'clicks');
    }

    private function count(Request $request, int $ad, string $column): Response
    {
        $id = Advertisement::query()->live()->whereKey($ad)->firstOrFail(['id'])->id;
        $visitor = sha1($request->ip().'|'.$request->userAgent());

        if (Cache::add("ad-{$column}:{$id}:{$visitor}", true, now()->addMinutes(self::COUNT_WINDOW_MINUTES))) {
            Advertisement::query()->whereKey($id)->toBase()->increment($column);
        }

        return response()->noContent();
    }
}
