<?php

use App\Enums\MediaType;
use App\Enums\VideoProvider;
use App\Models\Gallery;
use App\Models\MediaFile;
use App\Services\RoleService;
use Inertia\Testing\AssertableInertia as Assert;

function galleryPayload(array $overrides = []): array
{
    return array_replace([
        'type' => 'photo',
        'cover_media_id' => null,
        'status' => 'published',
        'published_at' => null,
        'is_featured' => true,
        'translations' => [
            'bn' => ['title' => 'বন্যার ছবি', 'slug' => null, 'description' => 'সিলেটের বন্যা'],
            'en' => ['title' => 'Flood in pictures', 'slug' => null, 'description' => null],
        ],
        'items' => [],
    ], $overrides);
}

test('editors create photo galleries with ordered, captioned photos', function () {
    [$first, $second] = MediaFile::factory()->count(2)->create();

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('galleries.store'), galleryPayload([
            'items' => [
                ['media_file_id' => $second->id, 'caption' => ['bn' => 'প্রথম', 'en' => null]],
                ['media_file_id' => $first->id, 'caption' => ['bn' => null, 'en' => 'Second']],
            ],
        ]))
        ->assertRedirect(route('galleries.index', ['type' => 'photo']))
        ->assertInertiaFlash('toast.type', 'success');

    $gallery = Gallery::query()->with(['items', 'translations'])->sole();

    expect($gallery)
        ->type->toBe('photo')
        ->status->toBe('published')
        ->is_featured->toBeTrue()
        ->cover_media_id->toBe($second->id)
        ->and($gallery->published_at)->not->toBeNull()
        ->and($gallery->translation('en')->slug)->toBe('flood-in-pictures')
        ->and($gallery->items->pluck('media_file_id')->all())->toBe([$second->id, $first->id])
        ->and($gallery->items->first()->caption)->toBe(['bn' => 'প্রথম']);
});

test('video galleries accept YouTube links and uploaded videos', function () {
    $upload = MediaFile::factory()->create(['type' => MediaType::VIDEO, 'mime_type' => 'video/mp4']);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('galleries.store'), galleryPayload([
            'type' => 'video',
            'items' => [
                ['video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'caption' => []],
                ['media_file_id' => $upload->id, 'caption' => []],
            ],
        ]))
        ->assertSessionHasNoErrors();

    $items = Gallery::query()->sole()->items;

    expect($items[0])
        ->video_provider->toBe(VideoProvider::YOUTUBE)
        ->video_id->toBe('dQw4w9WgXcQ')
        ->media_file_id->toBeNull()
        ->and($items[1])
        ->media_file_id->toBe($upload->id)
        ->video_url->toBeNull();
});

test('gallery items must match the gallery type', function () {
    $video = MediaFile::factory()->create(['type' => MediaType::VIDEO]);
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->post(route('galleries.store'), galleryPayload(['items' => [['media_file_id' => $video->id]]]))
        ->assertSessionHasErrors('items.0');

    $this->actingAs($editor)
        ->post(route('galleries.store'), galleryPayload([
            'type' => 'video',
            'items' => [['video_url' => 'https://vimeo.com/12345']],
        ]))
        ->assertSessionHasErrors('items.0.video_url');

    expect(Gallery::query()->count())->toBe(0);
});

test('saving a gallery replaces its items and keeps its type', function () {
    $gallery = Gallery::factory()->create();
    [$old, $new] = MediaFile::factory()->count(2)->create();
    $gallery->items()->create(['media_file_id' => $old->id, 'sort_order' => 0]);
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->get(route('galleries.edit', $gallery))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/galleries/Edit')
            ->where('gallery.items.0.media.id', $old->id)
            ->where('gallery.items.0.caption', ['bn' => null, 'en' => null]));

    $this->actingAs($editor)
        ->put(route('galleries.update', $gallery), galleryPayload(['type' => 'video', 'items' => [['media_file_id' => $new->id]]]))
        ->assertSessionHasErrors('type');

    $payload = galleryPayload(['items' => [['media_file_id' => $new->id]]]);
    unset($payload['type']);

    $this->actingAs($editor)->put(route('galleries.update', $gallery), $payload)->assertSessionHasNoErrors();

    expect($gallery->refresh()->items->pluck('media_file_id')->all())->toBe([$new->id])
        ->and($gallery->type)->toBe('photo');
});

test('gallery permissions are separate for photo and video', function () {
    $photoDesk = makeUserWithPermissions(['gallery_photo_access', 'gallery_photo_create']);
    Gallery::factory()->video()->create();

    $this->actingAs($photoDesk)
        ->get(route('galleries.index', ['type' => 'video']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('type', 'photo')
            ->where('types', ['photo'])
            ->has('galleries.data', 0));

    $this->actingAs($photoDesk)->get(route('galleries.create', ['type' => 'video']))->assertForbidden();
    $this->actingAs($photoDesk)->post(route('galleries.store'), galleryPayload(['type' => 'video']))->assertForbidden();
    $this->actingAs($photoDesk)->post(route('galleries.store'), galleryPayload())->assertSessionHasNoErrors();

    $this->actingAs(makeUser(RoleService::REPORTER))->get(route('galleries.index'))->assertForbidden();
});

test('deleting a gallery moves it to trash', function () {
    $gallery = Gallery::factory()->create();

    $this->actingAs(makeUser(RoleService::EDITOR))->delete(route('galleries.destroy', $gallery))->assertRedirect();

    expect(Gallery::query()->count())->toBe(0)
        ->and(Gallery::withTrashed()->count())->toBe(1);
});
