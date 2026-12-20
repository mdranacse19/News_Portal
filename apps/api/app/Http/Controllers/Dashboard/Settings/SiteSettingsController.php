<?php

namespace App\Http\Controllers\Dashboard\Settings;

use App\Enums\AdPlacement;
use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Models\SeoDefault;
use App\Support\AppearanceSettings;
use App\Support\Locales;
use App\Support\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Site-wide settings: general, social, analytics, AdSense and SEO defaults.
 * Each tab is guarded by its own permission.
 */
class SiteSettingsController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        abort_if($user === null, 403);

        $groups = array_keys(array_filter(
            [...SiteSettings::GROUPS, 'seo' => 'seo'],
            fn (string $permission) => $user->can("{$permission}_access"),
        ));

        abort_if($groups === [], 403);

        $values = [];

        foreach ($groups as $group) {
            $values[$group] = $group === 'seo' ? $this->seoValues() : SiteSettings::group($group);
        }

        return Inertia::render('dashboard/settings/Index', [
            'groups' => $groups,
            'editable' => array_values(array_filter(
                $groups,
                fn (string $group) => $user->can(($group === 'seo' ? 'seo' : SiteSettings::GROUPS[$group]).'_update'),
            )),
            'values' => $values,
            'placements' => AdPlacement::options(),
            'pageTypes' => SiteSettings::PAGE_TYPES,
        ]);
    }

    public function update(Request $request, string $group): RedirectResponse
    {
        if ($group === 'seo') {
            return $this->updateSeo($request);
        }

        abort_unless(array_key_exists($group, SiteSettings::GROUPS), 404);
        Gate::authorize(SiteSettings::GROUPS[$group].'_update');

        SiteSettings::save($group, $request->validate(SiteSettings::rules($group)));

        $this->toast(ucfirst($group).' settings were saved.');

        return back();
    }

    private function updateSeo(Request $request): RedirectResponse
    {
        Gate::authorize('seo_update');

        $rules = [];

        foreach (Locales::all() as $locale) {
            $rules["{$locale}.site_name"] = ['nullable', 'string', 'max:120'];
            $rules["{$locale}.title_separator"] = ['required', 'string', 'max:8'];
            $rules["{$locale}.default_title"] = ['nullable', 'string', 'max:190'];
            $rules["{$locale}.default_description"] = ['nullable', 'string', 'max:500'];
            $rules["{$locale}.og_image_id"] = ['nullable', 'integer', Rule::exists('media_files', 'id')->where('type', MediaType::IMAGE->value)];
            $rules["{$locale}.twitter_handle"] = ['nullable', 'string', 'max:64', 'regex:/^@?[A-Za-z0-9_]{1,15}$/'];
        }

        $data = $request->validate($rules);

        DB::transaction(function () use ($data): void {
            foreach (Locales::all() as $locale) {
                $row = $data[$locale];
                $row['twitter_handle'] = filled($row['twitter_handle'] ?? null) ? '@'.ltrim($row['twitter_handle'], '@') : null;

                if (blank($row['site_name'] ?? null)) {
                    unset($row['site_name']);
                }

                $defaults = SeoDefault::query()->firstOrNew(['locale' => $locale]);
                $defaults->fill($row);
                $defaults->site_name ??= AppearanceSettings::siteName($locale) ?? (string) config('app.name');
                $defaults->save();
            }
        });

        $this->toast('Search and sharing settings were saved.');

        return back();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function seoValues(): array
    {
        $rows = SeoDefault::query()->with('ogImage')->get()->keyBy('locale');
        $values = [];

        foreach (Locales::all() as $locale) {
            $row = $rows->get($locale);

            $values[$locale] = [
                'site_name' => $row->site_name ?? config('app.name'),
                'title_separator' => $row->title_separator ?? '|',
                'default_title' => $row?->default_title,
                'default_description' => $row?->default_description,
                'og_image_id' => $row?->og_image_id,
                'og_image' => $row?->ogImage?->toAdminArray(),
                'twitter_handle' => $row?->twitter_handle,
            ];
        }

        return $values;
    }
}
