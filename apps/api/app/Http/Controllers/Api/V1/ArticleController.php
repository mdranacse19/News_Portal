<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ArticleResource;
use App\Models\Article;
use App\Support\Locales;

class ArticleController extends Controller
{
    public function show(string $locale, string $slug): ArticleResource
    {
        abort_unless(Locales::isValid($locale), 404);

        $article = Article::query()
            ->published()
            ->whereTranslatedSlug($slug, $locale)
            ->with(ArticleResource::RELATIONS)
            ->firstOrFail();

        return (new ArticleResource($article))->forLocale($locale);
    }

    /**
     * Unpublished article opened from the admin "Preview" button.
     */
    public function preview(string $token): ArticleResource
    {
        $article = Article::query()
            ->where('preview_token', $token)
            ->with(ArticleResource::RELATIONS)
            ->firstOrFail();

        $locale = Locales::resolve(request()->string('locale')->value());

        return (new ArticleResource($article))->forLocale($locale)->additional(['meta' => ['preview' => true]]);
    }
}
