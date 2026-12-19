<?php

use App\Enums\Permissions;
use App\Services\RoleService;

test('a module with some abilities granted is partially checked', function () {
    $selection = app(RoleService::class)->treeSelection(['article_access', 'article_create']);

    expect($selection['article_access'])->toBe(['checked' => true, 'partialChecked' => false])
        ->and($selection['article'])->toBe(['checked' => false, 'partialChecked' => true])
        ->and($selection['content'])->toBe(['checked' => false, 'partialChecked' => true])
        ->and($selection)->not->toHaveKey('category');
});

test('full access checks every node', function () {
    $selection = app(RoleService::class)->fullAccessSelection();

    foreach ([...Permissions::groupSlugs(), ...Permissions::values(), ...Permissions::all()] as $key) {
        expect($selection[$key]['checked'])->toBeTrue();
    }
});

test('tree-only keys are dropped before syncing', function () {
    expect(app(RoleService::class)->filterValidPermissions(['content', 'article', 'article_access', 'nope']))
        ->toBe(['article_access']);
});
