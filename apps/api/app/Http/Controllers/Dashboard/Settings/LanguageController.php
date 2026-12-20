<?php

namespace App\Http\Controllers\Dashboard\Settings;

use App\Enums\LanguageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\LanguageRequest;
use App\Models\Language;
use App\Services\LanguageService;
use App\Support\LanguagePresets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administration → Languages: add content languages, choose the default,
 * and activate, archive or remove them without losing translations.
 */
class LanguageController extends Controller
{
    public function __construct(private readonly LanguageService $languages) {}

    public function index(Request $request): Response
    {
        Gate::authorize('language_access');

        $usage = $this->languages->usage();
        $coverage = $this->languages->articleCoverage();
        $user = $request->user();

        $rows = Language::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Language $language): array => [
                'id' => $language->id,
                'code' => $language->code,
                'bcp47' => $language->bcp47,
                'name' => $language->name,
                'native_name' => $language->native_name,
                'direction' => $language->direction,
                'script' => $language->script,
                'font_stack' => $language->font_stack,
                'number_system' => $language->number_system,
                'fallback_code' => $language->fallback_code,
                'status' => $language->status->value,
                'is_default' => $language->is_default,
                'sort_order' => $language->sort_order,
                'usage' => $usage[$language->code] ?? [],
                'usage_total' => array_sum($usage[$language->code] ?? []),
                'article_coverage' => $coverage[$language->code] ?? 0,
            ])
            ->values();

        return Inertia::render('dashboard/languages/Index', [
            'languages' => $rows,
            'presets' => LanguagePresets::all(),
            'statuses' => array_map(fn (LanguageStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], LanguageStatus::cases()),
            'fontStacks' => Language::FONT_STACKS,
            'usageLabels' => LanguageService::LOCALE_TABLES,
            'rebuild' => [
                'required' => $this->languages->rebuildRequired(),
                'hookConfigured' => $this->languages->deployHookConfigured(),
            ],
            'can' => [
                'create' => $user?->can('language_create') === true,
                'update' => $user?->can('language_update') === true,
                'delete' => $user?->can('language_delete') === true,
                'translate' => $user?->can('language_translate') === true,
            ],
        ]);
    }

    public function store(LanguageRequest $request): RedirectResponse
    {
        $language = $this->languages->create($request->validated());

        $this->toast("{$language->name} was added.");

        return to_route('languages.index');
    }

    public function update(LanguageRequest $request, Language $language): RedirectResponse
    {
        $this->languages->update($language, $request->validated());

        $this->toast("{$language->name} was saved.");

        return to_route('languages.index');
    }

    public function makeDefault(Language $language): RedirectResponse
    {
        Gate::authorize('language_update');

        $this->languages->makeDefault($language);

        $this->toast("{$language->name} is now the default language.");

        return back();
    }

    public function reorder(Request $request): RedirectResponse
    {
        Gate::authorize('language_update');

        $validated = $request->validate([
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer', 'exists:languages,id'],
        ]);

        /** @var list<int> $ids */
        $ids = array_map('intval', $validated['ids']);

        $this->languages->reorder($ids);

        return back();
    }

    public function destroy(Language $language): RedirectResponse
    {
        Gate::authorize('language_delete');

        $name = $language->name;

        $this->languages->delete($language);

        $this->toast("{$name} was removed.");

        return to_route('languages.index');
    }

    public function rebuild(Request $request): RedirectResponse
    {
        Gate::authorize('language_update');

        if ($request->boolean('dismiss')) {
            $this->languages->dismissRebuild();

            return back();
        }

        $this->languages->triggerRebuild()
            ? $this->toast('Public site rebuild started.')
            : $this->toast('The deploy hook could not be reached. Rebuild the public site manually.', 'error');

        return back();
    }
}
