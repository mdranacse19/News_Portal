<?php

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\ArticleNote;
use App\Models\Category;
use App\Notifications\ArticleActivity;
use App\Services\Content\ArticleService;
use App\Services\RoleService;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

function liveStory(int $createdBy, string $title = 'Original headline'): Article
{
    $article = Article::factory()->published()->create([
        'created_by' => $createdBy,
        'category_id' => Category::factory()->create()->id,
    ]);
    $article->translations()->delete();
    $article->translations()->create(['locale' => 'en', 'title' => $title, 'slug' => str($title)->slug(), 'body' => '<p>Live text.</p>']);

    return $article->fresh();
}

function storyPayload(Article $article, array $overrides = []): array
{
    return array_replace_recursive([
        'status' => $article->status->value,
        'publish_at' => $article->publish_at?->toIso8601String(),
        'category_id' => $article->category_id,
        'tag_ids' => [],
        'is_featured' => $article->is_featured,
        'is_breaking' => $article->is_breaking,
        'translations' => ['en' => ['title' => 'Original headline', 'body' => '<p>Live text.</p>']],
    ], $overrides);
}

test('a reporter edit to a live story waits for an editor and leaves the live text alone', function () {
    Notification::fake();
    $reporter = makeUser(RoleService::REPORTER);
    $editor = makeUser(RoleService::EDITOR);
    $article = liveStory($reporter->id);

    $this->actingAs($reporter)
        ->put(route('articles.update', $article), storyPayload($article, [
            'translations' => ['en' => ['title' => 'Corrected headline']],
            'review_note' => 'Fixed a typo in the headline.',
        ]))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.type', 'info');

    expect($article->fresh()->translation('en')->title)->toBe('Original headline')
        ->and($article->pendingChange()->exists())->toBeTrue()
        ->and($article->notes()->value('kind'))->toBe(ArticleNote::CHANGES_PROPOSED);

    Notification::assertSentTo($editor, ArticleActivity::class, fn (ArticleActivity $n) => $n->note === 'Fixed a typo in the headline.');
    Notification::assertNotSentTo($reporter, ArticleActivity::class);

    // The reporter keeps working on their suggestion, not the live text.
    $this->actingAs($reporter)
        ->get(route('articles.edit', $article))
        ->assertInertia(fn (Assert $page) => $page
            ->where('article.translations.en.title', 'Corrected headline')
            ->where('pending.mine', true));

    // Editors see the live version unless they ask for the suggestion.
    $this->actingAs($editor)
        ->get(route('articles.edit', $article))
        ->assertInertia(fn (Assert $page) => $page
            ->where('article.translations.en.title', 'Original headline')
            ->where('pending.showing', false));
});

test('an editor approves suggested changes and the reporter is told', function () {
    Notification::fake();
    $reporter = makeUser(RoleService::REPORTER);
    $editor = makeUser(RoleService::EDITOR);
    $article = liveStory($reporter->id);

    $this->actingAs($reporter)->put(route('articles.update', $article), storyPayload($article, [
        'translations' => ['en' => ['title' => 'Corrected headline']],
    ]));

    $this->actingAs($editor)
        ->post(route('articles.pending.apply', $article))
        ->assertRedirect(route('articles.edit', $article));

    $article->refresh();

    expect($article->translation('en')->title)->toBe('Corrected headline')
        ->and($article->status)->toBe(ArticleStatus::PUBLISHED)
        ->and($article->pendingChange()->exists())->toBeFalse();

    Notification::assertSentTo($reporter, ArticleActivity::class, fn (ArticleActivity $n) => str_contains($n->message, 'were approved'));
});

test('an editor saving the loaded suggestion also clears it', function () {
    Notification::fake();
    $reporter = makeUser(RoleService::REPORTER);
    $editor = makeUser(RoleService::EDITOR);
    $article = liveStory($reporter->id);

    $this->actingAs($reporter)->put(route('articles.update', $article), storyPayload($article, [
        'translations' => ['en' => ['title' => 'Corrected headline']],
    ]));

    $this->actingAs($editor)
        ->put(route('articles.update', $article), storyPayload($article, [
            'translations' => ['en' => ['title' => 'Corrected headline, tweaked']],
            'apply_pending' => true,
        ]))
        ->assertSessionHasNoErrors();

    expect($article->fresh()->translation('en')->title)->toBe('Corrected headline, tweaked')
        ->and($article->pendingChange()->exists())->toBeFalse();
});

test('discarded suggestions tell the reporter why; reporters may withdraw their own', function () {
    Notification::fake();
    $reporter = makeUser(RoleService::REPORTER);
    $editor = makeUser(RoleService::EDITOR);
    $article = liveStory($reporter->id);

    $this->actingAs($reporter)->put(route('articles.update', $article), storyPayload($article, [
        'translations' => ['en' => ['title' => 'Corrected headline']],
    ]));

    $this->actingAs($editor)
        ->delete(route('articles.pending.discard', $article), ['note' => 'The original is correct.'])
        ->assertRedirect();

    expect($article->pendingChange()->exists())->toBeFalse()
        ->and($article->fresh()->translation('en')->title)->toBe('Original headline');
    Notification::assertSentTo($reporter, ArticleActivity::class, fn (ArticleActivity $n) => $n->note === 'The original is correct.');

    $this->actingAs($reporter)->put(route('articles.update', $article), storyPayload($article));
    $this->actingAs($reporter)->delete(route('articles.pending.discard', $article))->assertRedirect();
    expect($article->pendingChange()->exists())->toBeFalse();
});

test('reporters cannot approve suggestions', function () {
    $reporter = makeUser(RoleService::REPORTER);
    $article = liveStory($reporter->id);

    $this->actingAs($reporter)->put(route('articles.update', $article), storyPayload($article));

    $this->actingAs($reporter)
        ->post(route('articles.pending.apply', $article))
        ->assertForbidden();
});

test('submitting for review notifies editors and sending back notifies the reporter with the note', function () {
    Notification::fake();
    $reporter = makeUser(RoleService::REPORTER);
    $editor = makeUser(RoleService::EDITOR);
    $article = liveStory($reporter->id);
    $article->update(['status' => ArticleStatus::DRAFT, 'published_at' => null]);
    $payload = storyPayload($article);

    $this->actingAs($reporter)
        ->put(route('articles.update', $article), [...$payload, 'status' => 'review', 'review_note' => 'Ready when you are.'])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($editor, ArticleActivity::class, fn (ArticleActivity $n) => str_contains($n->message, 'for review') && $n->note === 'Ready when you are.');

    $this->actingAs($editor)
        ->put(route('articles.update', $article), [...$payload, 'status' => 'draft', 'review_note' => 'Add a source for the second quote.'])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($reporter, ArticleActivity::class, fn (ArticleActivity $n) => str_contains($n->message, 'sent back') && $n->note === 'Add a source for the second quote.');

    expect($article->notes()->pluck('kind')->all())->toBe([ArticleNote::SENT_BACK, ArticleNote::SUBMITTED]);
});

test('the reporter hears when their scheduled story goes live', function () {
    Notification::fake();
    $reporter = makeUser(RoleService::REPORTER);
    Article::factory()->create([
        'created_by' => $reporter->id,
        'status' => ArticleStatus::SCHEDULED,
        'publish_at' => now()->subMinute(),
    ]);

    app(ArticleService::class)->publishDue();

    Notification::assertSentTo($reporter, ArticleActivity::class, fn (ArticleActivity $n) => str_contains($n->message, 'went live as scheduled'));
});

test('notes reach everyone on the story except the writer', function () {
    Notification::fake();
    $reporter = makeUser(RoleService::REPORTER);
    $editor = makeUser(RoleService::EDITOR);
    $article = Article::factory()->create(['created_by' => $reporter->id]);

    $this->actingAs($editor)
        ->post(route('articles.notes.store', $article), ['body' => 'Can you call the ministry?'])
        ->assertRedirect();

    Notification::assertSentTo($reporter, ArticleActivity::class);
    Notification::assertNotSentTo($editor, ArticleActivity::class);
    expect($article->notes()->sole()->body)->toBe('Can you call the ministry?');
});

test('the bell lists, opens and clears notifications', function () {
    $reporter = makeUser(RoleService::REPORTER);
    $article = Article::factory()->create(['created_by' => $reporter->id]);
    $reporter->notify(new ArticleActivity($article, 'Your story was published', null, 'Editor'));

    $this->actingAs($reporter)
        ->getJson(route('notifications.index'))
        ->assertOk()
        ->assertJsonPath('unread', 1)
        ->assertJsonPath('items.0.message', 'Your story was published');

    $id = $reporter->notifications()->value('id');

    $this->actingAs($reporter)
        ->post(route('notifications.open', $id))
        ->assertRedirect(route('articles.edit', $article, false));

    expect($reporter->unreadNotifications()->count())->toBe(0);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('notifications.open', $id))
        ->assertNotFound();
});

test('users can turn story emails off', function () {
    $reporter = makeUser(RoleService::REPORTER);
    $article = Article::factory()->create();

    $this->actingAs($reporter)
        ->patch(route('profile.notifications'), ['email_notifications' => false])
        ->assertRedirect(route('profile.edit'));

    expect((new ArticleActivity($article, 'x'))->via($reporter->fresh()))->toBe(['database']);
});
