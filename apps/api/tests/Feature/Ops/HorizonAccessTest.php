<?php

use App\Services\RoleService;
use Illuminate\Support\Facades\Gate;

test('only developers pass the horizon gate', function () {
    expect(Gate::forUser(makeDeveloper())->allows('viewHorizon'))->toBeTrue()
        ->and(Gate::forUser(makeUser(RoleService::ADMIN))->allows('viewHorizon'))->toBeFalse()
        ->and(Gate::forUser(makeUser(RoleService::EDITOR))->allows('viewHorizon'))->toBeFalse()
        ->and(Gate::allows('viewHorizon'))->toBeFalse();
});

test('the queue dashboard is invisible to everyone else', function () {
    $this->get('/horizon')->assertRedirect(route('login'));

    $this->actingAs(makeUser(RoleService::ADMIN))->get('/horizon')->assertNotFound();
    $this->actingAs(makeUser(RoleService::EDITOR))->get('/horizon')->assertNotFound();
});

test('workers have room for image processing and retry failures', function () {
    $supervisor = config('horizon.defaults.supervisor-1');

    expect($supervisor['tries'])->toBeGreaterThanOrEqual(3)
        ->and($supervisor['timeout'])->toBeGreaterThanOrEqual(120)
        ->and(config('horizon.middleware'))->toContain('auth', 'developer');
});
