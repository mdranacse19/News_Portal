<?php

namespace App\Http\Controllers\Dashboard\Settings;

use App\Http\Controllers\Controller;
use App\Models\InterfaceTranslation;
use App\Models\User;
use App\Support\InterfaceCatalog;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administration → Languages → Interface text: translate the public site's
 * menus, labels and buttons per language without a code change.
 */
class InterfaceTextController extends Controller
{
    public function __construct(private readonly InterfaceCatalog $catalog) {}

    public function index(Request $request): Response
    {
        Gate::authorize('language_translate');

        $validated = $request->validate([
            'locale' => ['nullable', Rule::in(Locales::all())],
        ]);

        $default = Locales::default();
        $others = array_values(array_diff(Locales::all(), [$default]));
        $locale = $validated['locale'] ?? ($others[0] ?? $default);

        $reference = [...$this->catalog->base($default), ...$this->catalog->overrides($default)];
        $base = $this->catalog->base($locale);
        $overrides = $this->catalog->overrides($locale);

        $entries = array_map(fn (string $key): array => [
            'key' => $key,
            'group' => explode('.', $key)[0],
            'reference' => $reference[$key] ?? null,
            'builtin' => $base[$key] ?? null,
            'value' => $overrides[$key] ?? null,
        ], $this->catalog->keys());

        $translated = count(array_filter(
            $entries,
            fn (array $entry): bool => ($entry['value'] ?? $entry['builtin']) !== null,
        ));

        return Inertia::render('dashboard/languages/Interface', [
            'locale' => $locale,
            'referenceLocale' => $default,
            'entries' => $entries,
            'progress' => [
                'translated' => $translated,
                'total' => count($entries),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('language_translate');

        $validated = $request->validate([
            'locale' => ['required', Rule::in(Locales::all())],
            'values' => ['present', 'array', 'max:2000'],
            'values.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $locale = (string) $validated['locale'];
        $known = array_flip($this->catalog->keys());
        $base = $this->catalog->base($locale);

        /** @var User $user */
        $user = $request->user();

        /** @var array<string, string|null> $values */
        $values = $validated['values'];

        DB::transaction(function () use ($values, $known, $base, $locale, $user): void {
            foreach ($values as $key => $value) {
                $key = (string) $key;

                if (! isset($known[$key])) {
                    continue;
                }

                $value = $value === null ? '' : trim($value);

                // Empty or identical to the built-in text: drop the override.
                if ($value === '' || $value === ($base[$key] ?? null)) {
                    InterfaceTranslation::query()->where('locale', $locale)->where('key', $key)->first()?->delete();

                    continue;
                }

                InterfaceTranslation::query()->updateOrCreate(
                    ['locale' => $locale, 'key' => $key],
                    ['value' => $value, 'updated_by' => $user->id],
                );
            }
        });

        $this->toast('Interface text saved for '.Locales::englishName($locale).'.');

        return back();
    }
}
