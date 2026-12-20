<?php

use App\Enums\AdPlacement;
use App\Enums\Permissions;
use App\Models\Article;
use App\Models\SeoDefault;
use App\Models\Setting;
use App\Services\PublicApi\SeoBuilder;
use App\Services\RoleService;
use Inertia\Testing\AssertableInertia as Assert;

test('admins see a getting-started checklist that ticks off finished steps', function () {
    Setting::put('general', 'contact_email', 'desk@example.com');
    Article::factory()->published()->create();

    $this->actingAs(makeUser(RoleService::ADMIN))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('setup', fn ($steps) => collect($steps)->pluck('done', 'key')->only(['brand', 'contact', 'story'])->all() === [
                'brand' => false,
                'contact' => true,
                'story' => true,
            ]));
});

test('reporters do not get the setup checklist', function () {
    $this->actingAs(makeUser(RoleService::REPORTER))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('setup', []));
});

test('the Appearance Studio name is used for search titles', function () {
    SeoDefault::query()->create(['locale' => 'en', 'site_name' => 'Old name', 'title_separator' => '|']);
    Setting::put('appearance_theme', 'site_name', ['en' => 'Daily Probaho', 'bn' => null]);

    $seo = app(SeoBuilder::class)->build('en', ['title' => 'Budget', 'path' => '/en/budget']);

    expect($seo['title'])->toBe('Budget | Daily Probaho')
        ->and($seo['og']['site_name'])->toBe('Daily Probaho');
});

test('saving search defaults without a site name keeps the stored one', function () {
    SeoDefault::query()->create(['locale' => 'en', 'site_name' => 'Khobor', 'title_separator' => '|']);

    $this->actingAs(makeUser(RoleService::ADMIN))
        ->put(route('site-settings.update', 'seo'), [
            'bn' => ['title_separator' => '|'],
            'en' => ['title_separator' => '-'],
        ])
        ->assertSessionHasNoErrors();

    expect(SeoDefault::query()->where('locale', 'en')->value('site_name'))->toBe('Khobor')
        ->and(SeoDefault::query()->where('locale', 'bn')->value('site_name'))->not->toBeEmpty();
});

test('ad places have readable names and recommended sizes', function () {
    expect(AdPlacement::HOME_TOP->label())->toBe('Homepage — below the top stories')
        ->and(AdPlacement::SIDEBAR_TOP->size())->toBe('300×250')
        ->and(AdPlacement::options()[0])->toHaveKeys(['value', 'label', 'size']);
});

test('every ability in the role editor explains itself', function () {
    $abilities = collect(Permissions::byPrimeVueGroup([], true))
        ->flatMap(fn (array $group) => $group['children'] ?? [$group])
        ->flatMap(fn (array $module) => $module['children'] ?? []);

    expect($abilities)->not->toBeEmpty()
        ->and($abilities->filter(fn (array $ability) => blank($ability['description'] ?? null))->pluck('key')->all())->toBe([]);
});
