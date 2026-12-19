<?php

use App\Models\Article;

test('search matches headline, summary and body in the requested locale', function () {
    $byTitle = Article::factory()->published()->create();
    $byTitle->translation('en')->update(['title' => 'Monsoon floods hit the capital']);
    $bySummary = Article::factory()->published()->create();
    $bySummary->translation('en')->update(['summary' => 'Officials warn of more floods this week']);
    $byBody = Article::factory()->published()->create();
    $byBody->translation('en')->update(['body' => '<p>Flood shelters opened overnight.</p>']);
    Article::factory()->published()->create();
    Article::factory()->create()->translation('en')->update(['title' => 'Draft about floods']);

    $response = $this->getJson('/api/v1/search?locale=en&q=flood')
        ->assertOk()
        ->assertJsonPath('meta.query', 'flood')
        ->assertJsonPath('meta.pagination.total', 3)
        ->assertJsonPath('meta.seo.robots', 'noindex, follow')
        ->assertJsonPath('meta.seo.title', 'Search: flood | '.config('app.name'));

    expect(collect($response->json('data'))->pluck('id')->sort()->values()->all())
        ->toBe([$byTitle->id, $bySummary->id, $byBody->id]);
});

test('bengali search only looks at bengali text', function () {
    $article = Article::factory()->published()->create();
    $article->translation('bn')->update(['title' => 'রাজধানীতে ভারী বৃষ্টি']);

    $this->getJson('/api/v1/search?locale=bn&q='.urlencode('বৃষ্টি'))
        ->assertOk()
        ->assertJsonPath('data.0.id', $article->id)
        ->assertJsonPath('meta.seo.title', 'অনুসন্ধান: বৃষ্টি | '.config('app.name'));

    $this->getJson('/api/v1/search?locale=en&q='.urlencode('বৃষ্টি'))->assertOk()->assertJsonCount(0, 'data');
});

test('search needs a query of at least two characters', function () {
    $this->getJson('/api/v1/search')->assertUnprocessable()->assertJsonValidationErrors('q');
    $this->getJson('/api/v1/search?q=a')->assertUnprocessable()->assertJsonValidationErrors('q');
    $this->getJson('/api/v1/search?q='.str_repeat('a', 101))->assertUnprocessable();
});
