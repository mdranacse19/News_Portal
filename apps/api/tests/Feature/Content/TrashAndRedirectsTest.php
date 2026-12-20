<?php

use App\Models\Article;
use App\Models\Gallery;
use App\Models\MediaFile;
use App\Models\SlugRedirect;
use App\Models\Tag;
use App\Services\Content\ArticleService;
use App\Services\RoleService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;

test('tags go to trash, disappear from stories and come back on restore', function () {
    $editor = makeUser(RoleService::EDITOR);
    $tag = Tag::factory()->create();
    $article = Article::factory()->published()->create();
    $article->tags()->attach($tag);

    $this->actingAs($editor)->delete(route('tags.destroy', $tag))->assertRedirect();

    expect($article->tags()->count())->toBe(0);

    $this->actingAs($editor)
        ->get(route('tags.index', ['trashed' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.trashed', true)
            ->where('tags.data.0.id', $tag->id));

    $this->actingAs($editor)->post(route('tags.restore', $tag->id))->assertRedirect();

    expect($article->tags()->count())->toBe(1);
});

test('typing the name of a trashed tag in a story restores it instead of duplicating it', function () {
    $tag = Tag::factory()->create();
    $name = $tag->translation('en')->name;
    $tag->delete();

    $ids = (fn (): array => $this->createTags([$name]))->call(app(ArticleService::class));

    expect($ids)->toBe([$tag->id])
        ->and($tag->refresh()->trashed())->toBeFalse();
});

test('galleries in trash are listed and can be restored', function () {
    $editor = makeUser(RoleService::EDITOR);
    $gallery = Gallery::factory()->published()->create();

    $this->actingAs($editor)->delete(route('galleries.destroy', $gallery))->assertRedirect();

    $this->actingAs($editor)
        ->get(route('galleries.index', ['trashed' => 1]))
        ->assertInertia(fn (Assert $page) => $page->where('galleries.data.0.id', $gallery->id));

    $this->actingAs($editor)->post(route('galleries.restore', $gallery->id))->assertRedirect();

    expect($gallery->refresh()->trashed())->toBeFalse();
});

test('reporters cannot restore what they may not delete', function () {
    $tag = Tag::factory()->create();
    $tag->delete();

    $this->actingAs(makeUser(RoleService::REPORTER))->post(route('tags.restore', $tag->id))->assertForbidden();
});

test('media usage counts the stories and galleries that show a file', function () {
    $media = MediaFile::factory()->create();
    Article::factory()->create(['featured_media_id' => $media->id]);
    Gallery::factory()->create(['cover_media_id' => $media->id]);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->getJson(route('media.usage', $media))
        ->assertOk()
        ->assertExactJson(['stories' => 1, 'galleries' => 1, 'other' => 0]);
});

test('media left in trash is pruned after the trash period', function () {
    $old = MediaFile::factory()->create();
    $recent = MediaFile::factory()->create();
    $old->delete();
    $recent->delete();
    MediaFile::onlyTrashed()->whereKey($old->id)->update(['deleted_at' => now()->subDays(MediaFile::TRASH_DAYS + 1)]);

    $this->artisan('model:prune', ['--model' => [MediaFile::class]])->assertSuccessful();

    expect(MediaFile::withTrashed()->pluck('id')->all())->toBe([$recent->id]);
});

test('a changed slug keeps answering on the old address so the site can redirect', function () {
    $article = Article::factory()->published()->create();
    $old = $article->translation('en')->slug;

    $article->translations()->where('locale', 'en')->sole()->update(['slug' => 'brand-new-address']);

    expect(SlugRedirect::query()->where('old_slug', $old)->value('owner_id'))->toBe($article->id);

    $this->getJson("/api/v1/articles/{$old}?locale=en")
        ->assertOk()
        ->assertJsonPath('data.alternates.en', '/en/article/brand-new-address');
});

test('a slug that becomes live again stops redirecting', function () {
    $tag = Tag::factory()->create();
    $translation = $tag->translations()->where('locale', 'en')->sole();
    $original = $translation->slug;

    $translation->update(['slug' => 'renamed']);
    $translation->update(['slug' => $original]);

    expect(SlugRedirect::query()->pluck('old_slug')->all())->toBe(['renamed']);
});

test('admins see a dashboard notice when the nightly backup is missing', function () {
    Config::set('developer.backup.daily', true);
    Cache::forget('system-status:backup-hours');

    $this->actingAs(makeUser(RoleService::ADMIN))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => expect(collect($page->toArray()['props']['systemAlerts'])->pluck('id'))->toContain('backup'));
});
