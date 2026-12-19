<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

it('redirects the root url to the admin dashboard', function () {
    $this->get('/')->assertRedirect('/dashboard');
});

it('sends guests to the login screen', function () {
    $this->get('/dashboard')->assertRedirect(route('login'));
});

it('renders the login screen without a registration link', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('auth/Login'));

    expect(Route::has('register'))->toBeFalse();
});

it('lets a verified user reach the dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertOk();
});

it('exposes the health check endpoint', function () {
    $this->get('/up')->assertOk();
});
