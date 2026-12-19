<?php

use App\Enums\ArticleStatus;
use App\Enums\VideoProvider;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Support\Slug;

test('english slugs are ascii and bengali slugs keep their letters', function () {
    expect(Slug::make('Flood waters rise in Sylhet!'))->toBe('flood-waters-rise-in-sylhet')
        ->and(Slug::make('সিলেটে বন্যার পানি বাড়ছে, সতর্কতা জারি'))->toBe('সিলেটে-বন্যার-পানি-বাড়ছে-সতর্কতা-জারি')
        ->and(Slug::make('  ঢাকা ২০২৬  '))->toBe('ঢাকা-২০২৬');
});

test('unique slugs get a numeric suffix per locale', function () {
    $article = Article::factory()->create();
    $taken = $article->translation('en')->slug;

    expect(Slug::unique($taken, 'article_translations', 'en', 'article_id'))->toBe($taken.'-2')
        ->and(Slug::unique($taken, 'article_translations', 'en', 'article_id', $article->id))->toBe($taken)
        ->and(Slug::unique($taken, 'article_translations', 'bn', 'article_id'))->toBe($taken);
});

test('youtube and facebook urls are recognised', function (string $url, VideoProvider $provider, string $id) {
    expect(VideoProvider::parse($url))->toBe(['provider' => $provider, 'id' => $id]);
})->with([
    ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', VideoProvider::YOUTUBE, 'dQw4w9WgXcQ'],
    ['https://youtu.be/dQw4w9WgXcQ?t=10', VideoProvider::YOUTUBE, 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/shorts/dQw4w9WgXcQ', VideoProvider::YOUTUBE, 'dQw4w9WgXcQ'],
    ['https://www.facebook.com/bbcbangla/videos/1234567890/', VideoProvider::FACEBOOK, '1234567890'],
    ['https://www.facebook.com/watch/?v=987654321', VideoProvider::FACEBOOK, '987654321'],
]);

test('unknown video urls are rejected', function () {
    expect(VideoProvider::parse('https://vimeo.com/123'))->toBeNull()
        ->and(VideoProvider::parse(''))->toBeNull();
});

test('workflow transitions follow the editorial flow', function () {
    expect(ArticleStatus::DRAFT->canTransitionTo(ArticleStatus::REVIEW))->toBeTrue()
        ->and(ArticleStatus::PUBLISHED->canTransitionTo(ArticleStatus::REVIEW))->toBeFalse()
        ->and(ArticleStatus::ARCHIVED->canTransitionTo(ArticleStatus::PUBLISHED))->toBeFalse()
        ->and(ArticleStatus::transitionNeedsPublishRight(ArticleStatus::DRAFT, ArticleStatus::REVIEW))->toBeFalse()
        ->and(ArticleStatus::transitionNeedsPublishRight(ArticleStatus::REVIEW, ArticleStatus::PUBLISHED))->toBeTrue()
        ->and(ArticleStatus::transitionNeedsPublishRight(ArticleStatus::PUBLISHED, ArticleStatus::DRAFT))->toBeTrue();
});

test('translations fall back to the default locale', function () {
    $article = Article::factory()->englishOnly()->create();
    $article->translations()->create(['locale' => 'bn', 'title' => 'শিরোনাম', 'slug' => 'শিরোনাম']);
    $article->load('translations');

    expect($article->translated('title', 'en'))->not->toBe('শিরোনাম')
        ->and($article->translated('title', 'fr'))->toBe('শিরোনাম');

    $article->translations()->where('locale', 'bn')->delete();
    $article->load('translations');

    expect($article->translation('bn', fallback: false))->toBeNull()
        ->and($article->translation('bn'))->toBeInstanceOf(ArticleTranslation::class);
});

test('only published articles past their publish time are public', function () {
    Article::factory()->published()->create();
    Article::factory()->create(['status' => ArticleStatus::PUBLISHED, 'published_at' => now()->addHour()]);
    Article::factory()->scheduled()->create();
    Article::factory()->create();

    expect(Article::query()->published()->count())->toBe(1);
});
