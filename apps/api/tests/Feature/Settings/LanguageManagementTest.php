<?php

use App\Enums\LanguageStatus;
use App\Models\InterfaceTranslation;
use App\Models\Language;
use App\Services\LanguageService;
use App\Services\RoleService;
use App\Support\Locales;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function arabic(array $overrides = []): array
{
    return [
        'code' => 'ar',
        'bcp47' => 'ar-SA',
        'name' => 'Arabic',
        'native_name' => 'العربية',
        'direction' => 'rtl',
        'script' => 'Arab',
        'font_stack' => 'arabic',
        'number_system' => 'arab',
        'fallback_code' => 'en',
        'status' => 'editorial',
        ...$overrides,
    ];
}

test('the languages screen requires language permissions', function () {
    $this->actingAs(makeUser(RoleService::EDITOR))
        ->get(route('languages.index'))
        ->assertForbidden();

    $this->actingAs(makeUserWithPermissions(['language_access']))
        ->get(route('languages.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/languages/Index')
            ->has('languages', 2)
            ->where('can.create', false));

    $this->actingAs(makeUserWithPermissions(['language_access']))
        ->post(route('languages.store'), arabic())
        ->assertForbidden();
});

test('a new language starts editorial and stays off the public API', function () {
    $this->actingAs(makeUser(RoleService::ADMIN))
        ->post(route('languages.store'), arabic())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('languages.index'));

    expect(Locales::all())->toContain('ar')
        ->and(Locales::public())->not->toContain('ar')
        ->and(Locales::direction('ar'))->toBe('rtl')
        ->and(Locales::fallbacks('ar'))->toBe(['en', 'bn']);

    $this->getJson(route('api.v1.locales'))
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson(route('api.v1.home', ['locale' => 'ar']))
        ->assertJsonPath('meta.locale', Locales::default());
});

test('activating a language publishes it and flags a rebuild', function () {
    $admin = makeUser(RoleService::ADMIN);
    $this->actingAs($admin)->post(route('languages.store'), arabic());
    $language = Language::query()->where('code', 'ar')->firstOrFail();

    expect(app(LanguageService::class)->rebuildRequired())->toBeFalse();

    $this->actingAs($admin)
        ->put(route('languages.update', $language), arabic(['status' => 'active']))
        ->assertSessionHasNoErrors();

    expect(Locales::public())->toContain('ar')
        ->and(app(LanguageService::class)->rebuildRequired())->toBeTrue();

    $this->getJson(route('api.v1.locales'))
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.2.code', 'ar')
        ->assertJsonPath('data.2.dir', 'rtl');
});

test('language codes and bcp47 tags are validated', function () {
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($admin)
        ->post(route('languages.store'), arabic(['code' => 'Arabic!', 'bcp47' => 'nope nope']))
        ->assertSessionHasErrors(['code', 'bcp47']);

    $this->actingAs($admin)
        ->post(route('languages.store'), arabic(['code' => 'en']))
        ->assertSessionHasErrors('code');

    $this->actingAs($admin)
        ->post(route('languages.store'), arabic(['fallback_code' => 'ar']))
        ->assertSessionHasErrors('fallback_code');
});

test('a language with content keeps its code and can only be archived', function () {
    $admin = makeUser(RoleService::ADMIN);
    $this->actingAs($admin)->post(route('languages.store'), arabic());
    $language = Language::query()->where('code', 'ar')->firstOrFail();

    InterfaceTranslation::query()->create(['locale' => 'ar', 'key' => 'nav.home', 'value' => 'الرئيسية']);

    $this->actingAs($admin)
        ->put(route('languages.update', $language), arabic(['code' => 'ara']))
        ->assertSessionHasErrors('code');

    $this->actingAs($admin)
        ->delete(route('languages.destroy', $language))
        ->assertSessionHasErrors('language');

    $this->actingAs($admin)
        ->put(route('languages.update', $language), arabic(['status' => 'archived']))
        ->assertSessionHasNoErrors();

    expect($language->refresh()->status)->toBe(LanguageStatus::ARCHIVED)
        ->and(Locales::all())->not->toContain('ar')
        ->and(InterfaceTranslation::query()->where('locale', 'ar')->exists())->toBeTrue();
});

test('an unused language can be removed', function () {
    $admin = makeUser(RoleService::ADMIN);
    $this->actingAs($admin)->post(route('languages.store'), arabic());
    $language = Language::query()->where('code', 'ar')->firstOrFail();

    $this->actingAs(makeUserWithPermissions(['language_access', 'language_update']))
        ->delete(route('languages.destroy', $language))
        ->assertForbidden();

    $this->actingAs($admin)
        ->delete(route('languages.destroy', $language))
        ->assertSessionHasNoErrors();

    expect(Language::query()->where('code', 'ar')->exists())->toBeFalse();
});

test('the default language is protected and can be switched', function () {
    $admin = makeUser(RoleService::ADMIN);
    $bangla = Language::query()->where('code', 'bn')->firstOrFail();
    $english = Language::query()->where('code', 'en')->firstOrFail();

    $this->actingAs($admin)
        ->delete(route('languages.destroy', $bangla))
        ->assertSessionHasErrors('language');

    $this->actingAs($admin)
        ->put(route('languages.update', $bangla), [
            ...$bangla->only(['code', 'bcp47', 'name', 'native_name', 'direction', 'script', 'font_stack', 'number_system']),
            'status' => 'archived',
        ])
        ->assertSessionHasErrors('status');

    $this->actingAs($admin)->post(route('languages.store'), arabic());
    $arabic = Language::query()->where('code', 'ar')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('languages.default', $arabic))
        ->assertSessionHasErrors('language');

    $this->actingAs($admin)
        ->post(route('languages.default', $english))
        ->assertSessionHasNoErrors();

    expect(Locales::default())->toBe('en')
        ->and($bangla->refresh()->is_default)->toBeFalse()
        ->and(Language::query()->where('is_default', true)->count())->toBe(1);
});

test('languages can be reordered', function () {
    $bangla = Language::query()->where('code', 'bn')->firstOrFail();
    $english = Language::query()->where('code', 'en')->firstOrFail();

    $this->actingAs(makeUser(RoleService::ADMIN))
        ->post(route('languages.reorder'), ['ids' => [$english->id, $bangla->id]])
        ->assertSessionHasNoErrors();

    expect(Locales::all())->toBe(['en', 'bn']);
});

test('the rebuild hook is called when configured', function () {
    config(['news.frontend_deploy_hook' => 'https://deploy.example.test/hook']);
    Http::fake(['deploy.example.test/*' => Http::response(['ok' => true])]);

    $english = Language::query()->where('code', 'en')->firstOrFail();
    $admin = makeUser(RoleService::ADMIN);
    $this->actingAs($admin)->post(route('languages.default', $english));

    expect(app(LanguageService::class)->rebuildRequired())->toBeTrue();

    $this->actingAs($admin)->post(route('languages.rebuild'))->assertSessionHasNoErrors();

    Http::assertSentCount(1);
    expect(app(LanguageService::class)->rebuildRequired())->toBeFalse();
});

test('interface text overrides are managed per language and served publicly', function () {
    $this->actingAs(makeUserWithPermissions(['language_access']))
        ->get(route('languages.interface.index'))
        ->assertForbidden();

    $translator = makeUserWithPermissions(['language_access', 'language_translate']);

    $this->actingAs($translator)
        ->get(route('languages.interface.index', ['locale' => 'en']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/languages/Interface')
            ->where('locale', 'en')
            ->where('referenceLocale', 'bn')
            ->has('entries'));

    $this->actingAs($translator)
        ->put(route('languages.interface.update'), [
            'locale' => 'en',
            'values' => [
                'nav.home' => 'Front page',
                'site.name' => '',
                'not.a.real.key' => 'ignored',
            ],
        ])
        ->assertSessionHasNoErrors();

    expect(InterfaceTranslation::query()->pluck('value', 'key')->all())->toBe(['nav.home' => 'Front page']);

    $this->getJson(route('api.v1.interface', ['locale' => 'en']))
        ->assertOk()
        ->assertJsonPath('data', ['nav.home' => 'Front page'])
        ->assertJsonPath('meta.locale', 'en');

    $this->actingAs($translator)
        ->put(route('languages.interface.update'), [
            'locale' => 'en',
            'values' => ['nav.home' => ''],
        ]);

    expect(InterfaceTranslation::query()->count())->toBe(0);
    $this->getJson(route('api.v1.interface', ['locale' => 'en']))->assertJsonPath('data', []);
});
