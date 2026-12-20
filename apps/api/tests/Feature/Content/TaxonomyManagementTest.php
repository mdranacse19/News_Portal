<?php

use App\Enums\MediaType;
use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\MediaFile;
use App\Models\Tag;
use App\Services\RoleService;
use Inertia\Testing\AssertableInertia as Assert;

function categoryPayload(array $overrides = []): array
{
    return array_replace_recursive([
        'parent_id' => null,
        'sort_order' => 1,
        'is_active' => true,
        'show_in_menu' => true,
        'color' => '#b80000',
        'translations' => [
            'bn' => ['name' => 'বাংলাদেশ', 'slug' => null],
            'en' => ['name' => 'Bangladesh', 'slug' => null],
        ],
    ], $overrides);
}

test('editors create bilingual categories with readable slugs', function () {
    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('categories.store'), categoryPayload())
        ->assertRedirect(route('categories.index'))
        ->assertInertiaFlash('toast.type', 'success');

    $category = Category::query()->with('translations')->sole();

    expect($category->translation('bn')->slug)->toBe('বাংলাদেশ')
        ->and($category->translation('en')->slug)->toBe('bangladesh')
        ->and($category->color)->toBe('#b80000');
});

test('a category needs a name in at least one language', function () {
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->post(route('categories.store'), categoryPayload(['translations' => ['bn' => ['name' => null], 'en' => ['name' => null]]]))
        ->assertSessionHasErrors(['translations.bn.name', 'translations.en.name']);

    $this->actingAs($editor)
        ->post(route('categories.store'), categoryPayload(['translations' => ['bn' => ['name' => null]]]))
        ->assertSessionHasNoErrors();

    expect(Category::query()->sole()->availableLocales())->toBe(['en']);
});

test('duplicate slugs get a suffix in the same language', function () {
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)->post(route('categories.store'), categoryPayload());
    $this->actingAs($editor)->post(route('categories.store'), categoryPayload());

    expect(Category::query()->latest('id')->first()->translation('en')->slug)->toBe('bangladesh-2');
});

test('a category cannot become a child of its own subcategory', function () {
    $parent = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $parent->id]);
    $grandChild = Category::factory()->create(['parent_id' => $child->id]);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->put(route('categories.update', $parent), categoryPayload(['parent_id' => $grandChild->id]))
        ->assertSessionHasErrors('parent_id');

    expect($parent->refresh()->parent_id)->toBeNull();
});

test('the category list is ordered as a tree', function () {
    $news = Category::factory()->named(['bn' => 'খবর', 'en' => 'News'])->create(['sort_order' => 1]);
    Category::factory()->named(['bn' => 'খেলা', 'en' => 'Sport'])->create(['sort_order' => 2]);
    Category::factory()->named(['bn' => 'ঢাকা', 'en' => 'Dhaka'])->create(['parent_id' => $news->id]);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/categories/Index')
            ->where('categories.0.names.en', 'News')
            ->where('categories.1.names.en', 'Dhaka')
            ->where('categories.1.depth', 1)
            ->where('categories.2.names.en', 'Sport'));
});

test('categories with subcategories or articles cannot be deleted', function () {
    $editor = makeUser(RoleService::EDITOR);
    $parent = Category::factory()->create();
    Category::factory()->create(['parent_id' => $parent->id]);
    $withArticles = Category::factory()->create();
    Article::factory()->create(['category_id' => $withArticles->id]);

    $this->actingAs($editor)->delete(route('categories.destroy', $parent))->assertInertiaFlash('toast.type', 'error');
    $this->actingAs($editor)->delete(route('categories.destroy', $withArticles))->assertInertiaFlash('toast.type', 'error');

    expect(Category::query()->count())->toBe(3);
});

test('deleting a category with stories can move them to another category first', function () {
    $editor = makeUser(RoleService::EDITOR);
    $old = Category::factory()->create();
    $target = Category::factory()->create();
    $articles = Article::factory()->count(2)->create(['category_id' => $old->id]);

    $this->actingAs($editor)
        ->delete(route('categories.destroy', $old), ['move_to' => $old->id])
        ->assertInertiaFlash('toast.type', 'error');

    $this->actingAs($editor)
        ->delete(route('categories.destroy', $old), ['move_to' => $target->id])
        ->assertInertiaFlash('toast.type', 'success');

    $this->assertSoftDeleted($old);
    expect($articles->map(fn (Article $article) => $article->refresh()->category_id)->unique()->all())
        ->toBe([$target->id]);
});

test('deleted categories go to trash and can be restored', function () {
    $editor = makeUser(RoleService::EDITOR);
    $parent = Category::factory()->create();
    $child = Category::factory()->create(['parent_id' => $parent->id]);

    $this->actingAs($editor)->delete(route('categories.destroy', $child))->assertInertiaFlash('toast.type', 'success');
    $this->actingAs($editor)->delete(route('categories.destroy', $parent))->assertInertiaFlash('toast.type', 'success');

    $this->assertSoftDeleted($child);

    $this->actingAs($editor)->post(route('categories.restore', $child->id))->assertRedirect();

    expect($child->refresh()->trashed())->toBeFalse()
        ->and($child->parent_id)->toBeNull();
});

test('reporters cannot manage categories', function () {
    $this->actingAs(makeUser(RoleService::REPORTER))->get(route('categories.index'))->assertForbidden();
    $this->actingAs(makeUser(RoleService::REPORTER))->post(route('categories.store'), categoryPayload())->assertForbidden();
});

test('tags can be created, renamed, searched and deleted', function () {
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->post(route('tags.store'), ['translations' => ['bn' => ['name' => 'নির্বাচন'], 'en' => ['name' => 'Election']]])
        ->assertRedirect();

    $tag = Tag::query()->sole();

    $this->actingAs($editor)
        ->put(route('tags.update', $tag), ['translations' => ['bn' => ['name' => 'নির্বাচন ২০২৬'], 'en' => ['name' => 'Election 2026']]])
        ->assertRedirect();

    expect($tag->refresh()->translation('en')->slug)->toBe('election-2026');

    $this->actingAs($editor)
        ->getJson(route('tags.search', ['q' => '2026']))
        ->assertOk()
        ->assertJsonPath('data.0.label', 'নির্বাচন ২০২৬ / Election 2026');

    $article = Article::factory()->create();
    $article->tags()->attach($tag);

    $this->actingAs($editor)->delete(route('tags.destroy', $tag))->assertRedirect();

    expect(Tag::query()->count())->toBe(0)
        ->and($article->tags()->count())->toBe(0);
});

test('reporters may add tags but not delete them', function () {
    $reporter = makeUser(RoleService::REPORTER);
    $tag = Tag::factory()->create();

    $this->actingAs($reporter)
        ->post(route('tags.store'), ['translations' => ['en' => ['name' => 'Weather']]])
        ->assertSessionHasNoErrors();

    $this->actingAs($reporter)->delete(route('tags.destroy', $tag))->assertForbidden();
});

test('authors have bilingual profiles, a photo and social links', function () {
    $photo = MediaFile::factory()->create();
    $user = makeUser(RoleService::REPORTER);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('authors.store'), [
            'user_id' => $user->id,
            'photo_media_id' => $photo->id,
            'email' => 'karim@example.com',
            'is_active' => true,
            'social' => ['x' => 'https://x.com/karim', 'facebook' => null],
            'translations' => [
                'bn' => ['name' => 'করিম রহমান', 'designation' => 'নিজস্ব প্রতিবেদক'],
                'en' => ['name' => 'Karim Rahman', 'designation' => 'Staff Reporter', 'bio' => 'Covers politics.'],
            ],
        ])
        ->assertRedirect(route('authors.index'));

    $author = Author::query()->sole();

    expect($author->user_id)->toBe($user->id)
        ->and($author->social)->toBe(['x' => 'https://x.com/karim'])
        ->and($author->translation('en')->slug)->toBe('karim-rahman')
        ->and($author->translation('bn')->slug)->toBe('করিম-রহমান');
});

test('an author photo must be an image and a user links to one author', function () {
    $video = MediaFile::factory()->create(['type' => MediaType::VIDEO]);
    $existing = Author::factory()->create(['user_id' => makeUser()->id]);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('authors.store'), [
            'user_id' => $existing->user_id,
            'photo_media_id' => $video->id,
            'social' => ['x' => 'not a url'],
            'translations' => ['en' => ['name' => 'Someone']],
        ])
        ->assertSessionHasErrors(['user_id', 'photo_media_id', 'social.x']);
});

test('deleting an author keeps their articles and restoring brings the byline back', function () {
    $author = Author::factory()->create(['user_id' => makeUser()->id]);
    $article = Article::factory()->create(['author_id' => $author->id]);
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)->delete(route('authors.destroy', $author))->assertRedirect();

    expect($article->refresh()->author)->toBeNull()
        ->and($author->refresh()->user_id)->toBeNull();

    $this->actingAs($editor)->post(route('authors.restore', $author->id))->assertRedirect();

    expect($article->refresh()->author?->id)->toBe($author->id);
});
