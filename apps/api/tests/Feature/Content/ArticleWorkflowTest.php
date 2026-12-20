<?php

use App\Enums\ArticleStatus;
use App\Enums\VideoProvider;
use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Services\Content\ArticleService;
use App\Services\RoleService;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

function articlePayload(array $overrides = []): array
{
    $category = Category::query()->first() ?? Category::factory()->create();

    return array_replace_recursive([
        'status' => 'draft',
        'publish_at' => null,
        'category_id' => $category->id,
        'author_id' => null,
        'tag_ids' => [],
        'is_featured' => false,
        'is_breaking' => false,
        'featured_media_id' => null,
        'video_url' => null,
        'translations' => [
            'bn' => [
                'title' => 'ঢাকায় ভারী বৃষ্টি',
                'kicker' => 'আবহাওয়া',
                'summary' => 'সারাদিন বৃষ্টি হতে পারে।',
                'body' => '<p>ঢাকায় আজ সকাল থেকে ভারী বৃষ্টি হচ্ছে।</p>',
            ],
            'en' => [
                'title' => 'Heavy rain in Dhaka',
                'summary' => 'Rain may continue all day.',
                'body' => '<p>Heavy rain has been falling in Dhaka since morning.</p>',
            ],
        ],
    ], $overrides);
}

test('a reporter writes a bilingual draft', function () {
    $reporter = makeUser(RoleService::REPORTER);

    $this->actingAs($reporter)
        ->post(route('articles.store'), articlePayload())
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $article = Article::query()->with('translations')->sole();

    expect($article->status)->toBe(ArticleStatus::DRAFT)
        ->and($article->created_by)->toBe($reporter->id)
        ->and($article->published_at)->toBeNull()
        ->and($article->translation('bn')->slug)->toBe('ঢাকায়-ভারী-বৃষ্টি')
        ->and($article->translation('en')->slug)->toBe('heavy-rain-in-dhaka')
        ->and($article->reading_time)->toBe(1);
});

test('article bodies are sanitised but keep safe embeds', function () {
    $body = '<h2>Update</h2><p onclick="steal()">Text <a href="javascript:alert(1)">bad</a> <a href="https://bbc.com">good</a></p>'
        .'<script>alert(1)</script>'
        .'<div data-youtube-video=""><iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ" width="640" height="360" allowfullscreen="true"></iframe></div>'
        .'<iframe src="https://evil.example/embed"></iframe>';

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('articles.store'), articlePayload(['translations' => ['en' => ['body' => $body, 'summary' => '<b>Bold</b> summary']]]))
        ->assertSessionHasNoErrors();

    $translation = Article::query()->sole()->translation('en');

    expect($translation->body)
        ->toContain('<h2>Update</h2>')
        ->toContain('href="https://bbc.com"')
        ->toContain('youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->toContain('data-youtube-video')
        ->not->toContain('<script')
        ->not->toContain('onclick')
        ->not->toContain('javascript:')
        ->not->toContain('evil.example')
        ->and($translation->summary)->toBe('Bold summary');
});

test('common xss payloads do not survive sanitising', function () {
    $body = '<p>Safe</p>'
        .'<img src="x" onerror="alert(1)">'
        .'<svg onload="alert(1)"><circle /></svg>'
        .'<a href="data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==">data</a>'
        .'<a href="  JaVaScRiPt:alert(1)">mixed case</a>'
        .'<p style="background:url(javascript:alert(1))">styled</p>'
        .'<form action="https://evil.example"><input name="pw"></form>'
        .'<object data="evil.swf"></object><embed src="evil.swf">'
        .'<iframe srcdoc="<script>alert(1)</script>"></iframe>'
        .'<style>body{display:none}</style>'
        .'<math><mtext><img src=x onerror=alert(1)></mtext></math>';

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('articles.store'), articlePayload(['translations' => ['en' => ['body' => $body]]]))
        ->assertSessionHasNoErrors();

    $html = strtolower((string) Article::query()->sole()->translation('en')->body);

    expect($html)->toContain('<p>safe</p>');

    foreach (['onerror', 'onload', '<svg', 'data:text', 'javascript:', 'style=', '<form', '<input', '<object', '<embed', 'srcdoc', '<style', '<math', '<script'] as $needle) {
        expect($html)->not->toContain($needle);
    }
});

test('reporters cannot publish, schedule or feature', function () {
    $reporter = makeUser(RoleService::REPORTER);

    $this->actingAs($reporter)
        ->post(route('articles.store'), articlePayload(['status' => 'published']))
        ->assertSessionHasErrors('status');

    $this->actingAs($reporter)
        ->post(route('articles.store'), articlePayload(['status' => 'review', 'is_featured' => true, 'is_breaking' => true]))
        ->assertSessionHasNoErrors();

    $article = Article::query()->sole();

    expect($article->status)->toBe(ArticleStatus::REVIEW)
        ->and($article->is_featured)->toBeFalse()
        ->and($article->is_breaking)->toBeFalse();
});

test('reporters edit only their own articles', function () {
    $reporter = makeUser(RoleService::REPORTER);
    $own = Article::factory()->create(['created_by' => $reporter->id]);
    $other = Article::factory()->create(['created_by' => makeUser(RoleService::REPORTER)->id]);

    $this->actingAs($reporter)->get(route('articles.edit', $own))->assertOk();
    $this->actingAs($reporter)->get(route('articles.edit', $other))->assertForbidden();
    $this->actingAs($reporter)->put(route('articles.update', $other), articlePayload())->assertForbidden();
    $this->actingAs($reporter)->delete(route('articles.destroy', $own))->assertForbidden();
});

test('editors publish articles and the publish time is kept', function () {
    $editor = makeUser(RoleService::EDITOR);
    $article = Article::factory()->inReview()->create();

    $this->actingAs($editor)
        ->put(route('articles.update', $article), articlePayload(['status' => 'published', 'is_breaking' => true]))
        ->assertSessionHasNoErrors();

    $article->refresh();
    $firstPublished = $article->published_at;

    expect($article->status)->toBe(ArticleStatus::PUBLISHED)
        ->and($firstPublished)->not->toBeNull()
        ->and($article->is_breaking)->toBeTrue()
        ->and($article->isPublished())->toBeTrue();

    $this->travel(2)->hours();

    $this->actingAs($editor)
        ->put(route('articles.update', $article), articlePayload(['status' => 'published']))
        ->assertSessionHasNoErrors();

    expect($article->refresh()->published_at->equalTo($firstPublished))->toBeTrue();
});

test('invalid workflow moves are rejected', function () {
    $article = Article::factory()->published()->create();

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->put(route('articles.update', $article), articlePayload(['status' => 'review']))
        ->assertSessionHasErrors('status');
});

test('scheduling needs a future time and the scheduler publishes it', function () {
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->post(route('articles.store'), articlePayload(['status' => 'scheduled', 'publish_at' => now()->subMinute()->toIso8601String()]))
        ->assertSessionHasErrors('publish_at');

    $this->actingAs($editor)
        ->post(route('articles.store'), articlePayload(['status' => 'scheduled', 'publish_at' => now()->addMinutes(30)->toIso8601String()]))
        ->assertSessionHasNoErrors();

    $article = Article::query()->sole();
    expect($article->status)->toBe(ArticleStatus::SCHEDULED)
        ->and(Article::query()->published()->count())->toBe(0);

    $this->artisan('articles:publish-scheduled')->assertSuccessful();
    expect($article->refresh()->status)->toBe(ArticleStatus::SCHEDULED);

    $this->travel(31)->minutes();
    $this->artisan('articles:publish-scheduled')->expectsOutputToContain('Published 1')->assertSuccessful();

    expect($article->refresh()->status)->toBe(ArticleStatus::PUBLISHED)
        ->and($article->isPublished())->toBeTrue();
});

test('unpublishing returns an article to draft and keeps its first publication date', function () {
    $article = Article::factory()->published()->create();
    $firstPublished = $article->published_at;

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->put(route('articles.update', $article), articlePayload(['status' => 'draft']))
        ->assertSessionHasNoErrors();

    expect($article->refresh()->status)->toBe(ArticleStatus::DRAFT)
        ->and($article->isPublished())->toBeFalse()
        ->and(Article::query()->published()->count())->toBe(0)
        ->and($article->published_at?->toIso8601String())->toBe($firstPublished?->toIso8601String());

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->put(route('articles.update', $article), articlePayload(['status' => 'published']))
        ->assertSessionHasNoErrors();

    expect($article->refresh()->published_at?->toIso8601String())->toBe($firstPublished?->toIso8601String());
});

test('a language tab with content but no headline is rejected instead of dropped', function () {
    $payload = articlePayload();
    $payload['translations']['en']['title'] = '';

    $this->actingAs(makeUser(RoleService::REPORTER))
        ->post(route('articles.store'), $payload)
        ->assertSessionHasErrors(['translations.en.title']);

    expect(Article::query()->count())->toBe(0);
});

test('tags are attached and new ones created from the editor', function () {
    $existing = Tag::factory()->create();

    $this->actingAs(makeUser(RoleService::REPORTER))
        ->post(route('articles.store'), articlePayload(['tag_ids' => [$existing->id], 'new_tags' => ['বন্যা', 'Monsoon']]))
        ->assertSessionHasNoErrors();

    $article = Article::query()->sole();

    expect($article->tags()->count())->toBe(3)
        ->and(Tag::query()->count())->toBe(3);

    $noTagRights = makeUserWithPermissions(['article_access', 'article_create', 'article_update']);

    $this->actingAs($noTagRights)
        ->post(route('articles.store'), articlePayload(['new_tags' => ['Sneaky']]))
        ->assertSessionHasErrors('new_tags');
});

test('video links must be youtube or facebook', function () {
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->post(route('articles.store'), articlePayload(['video_url' => 'https://vimeo.com/1234']))
        ->assertSessionHasErrors('video_url');

    $this->actingAs($editor)
        ->post(route('articles.store'), articlePayload(['video_url' => 'https://youtu.be/dQw4w9WgXcQ']))
        ->assertSessionHasNoErrors();

    $article = Article::query()->sole();

    expect($article->video_provider)->toBe(VideoProvider::YOUTUBE)
        ->and($article->video_id)->toBe('dQw4w9WgXcQ')
        ->and($article->embedUrl())->toContain('youtube-nocookie.com/embed/dQw4w9WgXcQ');
});

test('every save keeps a revision that can be restored', function () {
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)->post(route('articles.store'), articlePayload());
    $article = Article::query()->sole();

    $this->actingAs($editor)->put(route('articles.update', $article), articlePayload(['translations' => ['en' => ['title' => 'Rain eases in Dhaka']]]));

    expect($article->refresh()->translated('title', 'en'))->toBe('Rain eases in Dhaka')
        ->and($article->revisions()->count())->toBe(1);

    $revision = $article->revisions()->first();

    $this->actingAs($editor)
        ->post(route('articles.revisions.restore', [$article, $revision]))
        ->assertInertiaFlash('toast.type', 'success');

    expect($article->refresh()->load('translations')->translated('title', 'en'))->toBe('Heavy rain in Dhaka')
        ->and($article->revisions()->count())->toBe(2);
});

test('old revisions are pruned', function () {
    $article = Article::factory()->create();
    $service = app(ArticleService::class);

    foreach (range(1, ArticleService::REVISION_LIMIT + 5) as $i) {
        $service->snapshot($article, null);
    }

    expect($article->revisions()->count())->toBe(ArticleService::REVISION_LIMIT);
});

test('bulk actions respect permissions and status', function () {
    $drafts = Article::factory()->count(2)->create();
    $published = Article::factory()->published()->create();
    $target = Category::factory()->create();
    $editor = makeUser(RoleService::EDITOR);
    $ids = [...$drafts->modelKeys(), $published->id];

    $this->actingAs(makeUser(RoleService::REPORTER))
        ->post(route('articles.bulk'), ['action' => 'publish', 'ids' => $ids])
        ->assertInertiaFlash('toast.type', 'warning');

    expect(Article::query()->published()->count())->toBe(1);

    $this->actingAs($editor)->post(route('articles.bulk'), ['action' => 'publish', 'ids' => $ids])
        ->assertInertiaFlash('toast.message', '2 article(s) updated. 1 skipped (not allowed or not applicable).');
    expect(Article::query()->published()->count())->toBe(3);

    $this->actingAs($editor)->post(route('articles.bulk'), ['action' => 'feature', 'ids' => $ids]);
    expect(Article::query()->where('is_featured', true)->count())->toBe(3);

    $this->actingAs($editor)->post(route('articles.bulk'), ['action' => 'category', 'ids' => $ids, 'category_id' => $target->id]);
    expect(Article::query()->where('category_id', $target->id)->count())->toBe(3);

    $this->actingAs($editor)->post(route('articles.bulk'), ['action' => 'unpublish', 'ids' => [$published->id]]);
    expect($published->refresh()->status)->toBe(ArticleStatus::DRAFT);

    $this->actingAs($editor)->post(route('articles.bulk'), ['action' => 'delete', 'ids' => $ids]);
    expect(Article::query()->count())->toBe(0)
        ->and(Article::onlyTrashed()->count())->toBe(3);

    $this->actingAs($editor)->post(route('articles.restore', $published->id))->assertRedirect();
    expect(Article::query()->count())->toBe(1);
});

test('the article list filters by status and search', function () {
    Article::factory()->published()->create();
    Article::factory()->count(2)->create();
    $match = Article::factory()->create();
    $match->translations()->where('locale', 'en')->update(['title' => 'Cyclone Remal makes landfall']);

    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->get(route('articles.index', ['status' => 'draft']))
        ->assertInertia(fn (Assert $page) => $page->component('dashboard/articles/Index')->has('articles.data', 3));

    $this->actingAs($editor)
        ->get(route('articles.index', ['search' => 'Remal']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('articles.data', 1)
            ->where('articles.data.0.id', $match->id)
            ->where('articles.data.0.titles.en', 'Cyclone Remal makes landfall'));
});

test('the editor only offers statuses the user may choose', function () {
    $this->actingAs(makeUser(RoleService::REPORTER))
        ->get(route('articles.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/articles/Create')
            ->where('statuses', fn ($statuses) => collect($statuses)->pluck('value')->all() === ['draft', 'review']));
});

test('preview opens the public site with a token', function () {
    $article = Article::factory()->create();

    $response = $this->actingAs(makeUser(RoleService::EDITOR))->get(route('articles.preview', [$article, 'locale' => 'en']));

    $token = $article->refresh()->preview_token;

    expect($token)->not->toBeNull();
    $response->assertRedirect(config('news.frontend_url')."/en/preview/{$token}");
});

test('content changes are written to the activity log', function () {
    $this->actingAs(makeUser(RoleService::EDITOR))->post(route('articles.store'), articlePayload());

    $article = Article::query()->sole();

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->put(route('articles.update', $article), articlePayload(['status' => 'published']));

    $activity = Activity::query()->where('log_name', 'content')->where('subject_type', $article->getMorphClass())->latest('id')->first();

    expect($activity)->not->toBeNull()
        ->and($activity->event)->toBe('updated')
        ->and($activity->attribute_changes?->get('attributes')['status'] ?? null)->toBe('published')
        ->and(Activity::query()->where('log_name', 'content')->where('subject_type', (new Category)->getMorphClass())->exists())->toBeTrue();
});
