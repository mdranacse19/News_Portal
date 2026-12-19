<?php

use App\Models\Article;
use App\Services\RoleService;
use Inertia\Testing\AssertableInertia as Assert;

test('the dashboard shows newsroom figures to editors', function () {
    Article::factory()->published()->breaking()->create(['published_at' => now()]);
    Article::factory()->published()->create(['published_at' => now()->subDays(3)]);
    Article::factory()->inReview()->count(2)->create();
    Article::factory()->scheduled()->create();
    Article::factory()->create();

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('stats.articles.published_today', 1)
            ->where('stats.articles.published', 2)
            ->where('stats.articles.review', 2)
            ->where('stats.articles.scheduled', 1)
            ->where('stats.articles.draft', 1)
            ->where('stats.articles.breaking', 1)
            ->where('stats.users', null)
            ->has('recent', 6));
});

test('staff without newsroom access see no article figures', function () {
    Article::factory()->create();

    $this->actingAs(makeUser(RoleService::MODERATOR))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.articles', null)
            ->where('recent', []));

    $this->actingAs(makeUser(RoleService::ADMIN))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('stats.users', 2));
});
