<?php

namespace App\Http\Controllers\Dashboard\Appearance;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Support\AppearanceSettings;
use App\Support\InterfaceCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Storefront Appearance & Layout Studio: allows administrators to manage
 * branding, theme colors, masthead/footer menus and above-the-fold hero layout
 * without editing Nuxt source files.
 */
class AppearanceController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('appearance_access');

        /** @var User $actor */
        $actor = $request->user();

        $featuredArticles = Article::query()
            ->published()
            ->with('translations:id,article_id,locale,title')
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->limit(40)
            ->get()
            ->map(fn (Article $article): array => [
                'value' => $article->id,
                'label' => (string) ($article->translated('title') ?? "Article #{$article->id}"),
            ])
            ->values();

        $menuCategories = Category::query()
            ->active()
            ->where('show_in_menu', true)
            ->with('translations:id,category_id,locale,name')
            ->orderBy('sort_order')
            ->limit(8)
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => (string) $category->translated('name'),
                'color' => $category->color,
            ])
            ->values();

        return Inertia::render('dashboard/appearance/Index', [
            'values' => AppearanceSettings::adminValues(),
            'presets' => AppearanceSettings::colorPresets(),
            'previewText' => app(InterfaceCatalog::class)->previewText(),
            'featuredArticles' => $featuredArticles,
            'menuCategories' => $menuCategories,
            'editable' => $actor->can('appearance_update'),
        ]);
    }

    public function update(Request $request, string $group): RedirectResponse
    {
        abort_unless(in_array($group, AppearanceSettings::GROUPS, true), 404);
        Gate::authorize('appearance_update');

        $validated = $request->validate(AppearanceSettings::rules($group));
        AppearanceSettings::save($group, $validated);

        $this->toast(ucfirst($group).' appearance settings were saved.');

        return back();
    }
}
