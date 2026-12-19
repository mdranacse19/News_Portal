<?php

use App\Enums\Permissions;

test('every permission follows the module_ability naming', function () {
    foreach (Permissions::withDetails() as $name => $details) {
        expect($name)->toStartWith($details['value'].'_');
    }
});

test('tree keys are unique across groups, modules and permissions', function () {
    $keys = [...Permissions::groupSlugs(), ...Permissions::values(), ...Permissions::all()];

    expect($keys)->toHaveCount(count(array_unique($keys)));
});

test('every module starts with an access ability', function () {
    foreach (Permissions::cases() as $case) {
        expect(Permissions::abilities($case)[0])->toBe('access');
    }
});

test('the PrimeVue tree hides modules the user cannot access', function () {
    $tree = Permissions::byPrimeVueGroup(['article_access', 'article_create']);
    $keys = collect($tree)->flatMap(fn (array $group) => collect($group['children'] ?? [$group])->pluck('key'))->all();

    expect($keys)->toBe(['article']);

    $full = Permissions::byPrimeVueGroup([], true);
    expect(collect($full)->pluck('key')->all())->toContain('content', 'media-library', 'user-management');
});
