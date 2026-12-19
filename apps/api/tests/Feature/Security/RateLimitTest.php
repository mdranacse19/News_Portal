<?php

use App\Models\User;

test('login attempts are throttled per email and ip', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
    }

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])
        ->assertTooManyRequests();
});

test('the public api is limited per ip', function () {
    config(['news.api_rate_limit' => 2]);

    $this->getJson('/api/v1/locales')->assertOk();
    $this->getJson('/api/v1/locales')->assertOk();
    $this->getJson('/api/v1/locales')->assertTooManyRequests();

    // Another visitor has their own budget.
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
        ->getJson('/api/v1/locales')
        ->assertOk();
});

test('nuxt ssr with the server key is not limited', function () {
    config(['news.api_rate_limit' => 1, 'news.api_server_key' => 'ssr-secret']);

    foreach (range(1, 3) as $request) {
        $this->getJson('/api/v1/locales', ['X-Server-Key' => 'ssr-secret'])->assertOk();
    }

    $this->getJson('/api/v1/locales', ['X-Server-Key' => 'guess'])->assertOk();
    $this->getJson('/api/v1/locales', ['X-Server-Key' => 'guess'])->assertTooManyRequests();
});
