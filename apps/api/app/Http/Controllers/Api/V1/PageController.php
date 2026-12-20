<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Page;
use App\Models\PageTranslation;
use App\Services\PublicApi\PublicCache;
use App\Support\PublicUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PageController extends ApiController
{
    public function show(Request $request, string $slug): JsonResponse
    {
        $locale = $this->locale($request);
        $page = Page::query()->active()->whereCurrentOrOldSlug($slug, $locale)->firstOrFail();

        return $this->cached([PublicCache::ROOT], 'page', [$page->id, $locale], function () use ($page, $locale): array {
            $page->load('translations');

            /** @var PageTranslation $translation */
            $translation = $page->translation($locale, false);
            $alternates = $page->translations
                ->mapWithKeys(fn (PageTranslation $row) => [$row->locale => PublicUrl::page($row->locale, $row->slug)])
                ->all();

            return [
                'data' => [
                    'id' => $page->id,
                    'key' => $page->key,
                    'title' => $translation->title,
                    'slug' => $translation->slug,
                    'body' => $translation->body,
                    'updated_at' => $page->updated_at?->toIso8601String(),
                    'alternates' => $alternates,
                ],
                'meta' => [
                    'locale' => $locale,
                    'seo' => $this->seo->build($locale, [
                        'path' => PublicUrl::page($locale, $translation->slug),
                        'title' => $translation->title,
                        'description' => $translation->seo_description ?: Str::limit(strip_tags((string) $translation->body), 160),
                        'alternates' => $alternates,
                    ]),
                ],
            ];
        });
    }

    /**
     * Footer links per language, for the site payload.
     *
     * @return array<string, list<array{key: string|null, title: string, url: string}>>
     */
    public static function footerLinks(): array
    {
        $pages = Page::query()->active()->where('show_in_footer', true)->with('translations')->orderBy('sort_order')->orderBy('id')->get();
        $links = [];

        foreach ($pages as $page) {
            foreach ($page->translations as $translation) {
                $links[$translation->locale][] = [
                    'key' => $page->key,
                    'title' => $translation->title,
                    'url' => PublicUrl::page($translation->locale, $translation->slug),
                ];
            }
        }

        return $links;
    }
}
