<?php

use App\Models\Article;
use App\Models\BreakingNews;
use App\Services\RoleService;
use Inertia\Testing\AssertableInertia as Assert;

test('editors can manage standalone and article-linked breaking alerts', function () {
    $editor = makeUser(RoleService::EDITOR);
    $article = Article::factory()->published()->create(['published_at' => now()]);

    $this->actingAs($editor)
        ->get(route('breaking-news.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/breaking/Index')
            ->where('items', [])
            ->where('tickerSettings.enabled', true));

    $this->actingAs($editor)
        ->post(route('breaking-news.store'), [
            'article_id' => null,
            'external_url' => 'https://example.com/live-briefing',
            'open_in_new_tab' => true,
            'severity' => 'urgent',
            'is_active' => true,
            'ttl_hours' => 4,
            'headlines' => [
                'bn' => ['headline' => 'জরুরি সংবাদ ব্রিফিং শুরু হয়েছে'],
                'en' => ['headline' => 'Urgent live briefing has started'],
            ],
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($editor)
        ->post(route('breaking-news.store'), [
            'article_id' => $article->id,
            'external_url' => null,
            'open_in_new_tab' => false,
            'severity' => 'breaking',
            'is_active' => true,
            'ttl_hours' => 0,
            'headlines' => [
                'bn' => ['headline' => ''],
                'en' => ['headline' => ''],
            ],
        ])
        ->assertSessionHasNoErrors();

    expect(BreakingNews::query()->count())->toBe(2)
        ->and($article->fresh()->is_breaking)->toBeTrue();

    $this->getJson('/api/v1/site')
        ->assertOk()
        ->assertJsonCount(2, 'data.breaking.en')
        ->assertJsonPath('data.breaking.en.1.title', 'Urgent live briefing has started')
        ->assertJsonPath('data.breaking.en.1.severity', 'urgent');
});

test('expired or paused breaking alerts are excluded from public feeds', function () {
    $editor = makeUser(RoleService::EDITOR);

    $expired = BreakingNews::query()->create([
        'severity' => 'breaking',
        'is_active' => true,
        'sort_order' => 0,
        'expires_at' => now()->subMinute(),
        'created_by' => $editor->id,
    ]);
    $expired->translations()->create(['locale' => 'en', 'headline' => 'Already expired']);

    $live = BreakingNews::query()->create([
        'severity' => 'live',
        'is_active' => true,
        'sort_order' => 1,
        'expires_at' => now()->addHour(),
        'created_by' => $editor->id,
    ]);
    $live->translations()->create(['locale' => 'en', 'headline' => 'Currently live']);

    $this->getJson('/api/v1/home?locale=en')
        ->assertOk()
        ->assertJsonCount(1, 'data.breaking')
        ->assertJsonPath('data.breaking.0.title', 'Currently live');

    $this->actingAs($editor)
        ->post(route('breaking-news.toggle', $live))
        ->assertSessionHasNoErrors();

    $this->getJson('/api/v1/home?locale=en')
        ->assertOk()
        ->assertJsonCount(0, 'data.breaking');
});

test('articles bulk action can mark and unmark breaking stories', function () {
    $editor = makeUser(RoleService::EDITOR);
    $article = Article::factory()->published()->create(['is_breaking' => false]);

    $this->actingAs($editor)
        ->post(route('articles.bulk'), [
            'ids' => [$article->id],
            'action' => 'breaking',
        ])
        ->assertSessionHasNoErrors();

    expect($article->fresh()->is_breaking)->toBeTrue()
        ->and(BreakingNews::query()->where('article_id', $article->id)->where('is_active', true)->exists())->toBeTrue();

    $this->actingAs($editor)
        ->post(route('articles.bulk'), [
            'ids' => [$article->id],
            'action' => 'unbreaking',
        ])
        ->assertSessionHasNoErrors();

    expect($article->fresh()->is_breaking)->toBeFalse()
        ->and(BreakingNews::query()->where('article_id', $article->id)->where('is_active', true)->exists())->toBeFalse();
});
