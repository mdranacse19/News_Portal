<?php

use App\Enums\MediaType;
use App\Models\MediaFile;
use App\Services\RoleService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
});

test('uploading any image format converts the master file and variants to webp', function () {
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->post(route('media.store'), [
            'file' => UploadedFile::fake()->image('flood.jpg', 2000, 1200),
            'alt' => ['bn' => 'বন্যা', 'en' => 'Flood'],
            'credit' => 'Staff photographer',
        ])
        ->assertRedirect()
        ->assertInertiaFlash('toast.type', 'success');

    $media = MediaFile::query()->sole();

    expect($media->type)->toBe(MediaType::IMAGE)
        ->and($media->extension)->toBe('webp')
        ->and($media->mime_type)->toBe('image/webp')
        ->and($media->original_name)->toBe('flood.webp')
        ->and($media->path)->toEndWith('.webp')
        ->and($media->width)->toBe(2000)
        ->and($media->height)->toBe(1200)
        ->and($media->uploaded_by)->toBe($editor->id)
        ->and($media->altText('en'))->toBe('Flood')
        ->and(array_keys($media->variants))->toBe(['thumb', 'card', 'hero', 'og']);

    Storage::disk('public')->assertExists($media->path);
    $masterInfo = getimagesizefromstring((string) Storage::disk('public')->get($media->path));
    expect($masterInfo['mime'] ?? null)->toBe('image/webp');

    foreach ($media->variants as $path) {
        Storage::disk('public')->assertExists($path);
        expect($path)->toEndWith('.webp');
    }

    [$width, $height] = getimagesizefromstring((string) Storage::disk('public')->get($media->variants['card']));
    expect([$width, $height])->toBe([640, 360]);

    foreach (['logo.png', 'badge.gif'] as $filename) {
        $this->actingAs($editor)
            ->post(route('media.store'), ['file' => UploadedFile::fake()->image($filename, 300, 200)])
            ->assertSessionHasNoErrors();
    }

    expect(MediaFile::query()->pluck('extension')->unique()->all())->toBe(['webp'])
        ->and(MediaFile::query()->pluck('mime_type')->unique()->all())->toBe(['image/webp']);
});

test('very large images are scaled down on upload', function () {
    config(['news.media.max_dimension' => 1000]);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('media.store'), ['file' => UploadedFile::fake()->image('wide.png', 3000, 1500)]);

    $media = MediaFile::query()->sole();

    expect([$media->width, $media->height])->toBe([1000, 500]);
});

test('the same file uploaded twice is stored once', function () {
    $editor = makeUser(RoleService::EDITOR);
    $file = UploadedFile::fake()->image('same.jpg', 800, 600);

    $this->actingAs($editor)->post(route('media.store'), ['file' => $file]);
    $this->actingAs($editor)->post(route('media.store'), ['file' => $file]);

    expect(MediaFile::query()->count())->toBe(1);
});

test('json uploads from the media picker return the stored file', function () {
    $this->actingAs(makeUser(RoleService::REPORTER))
        ->postJson(route('media.store'), ['file' => UploadedFile::fake()->image('picker.jpg', 640, 480)])
        ->assertCreated()
        ->assertJsonPath('data.type', 'image')
        ->assertJsonStructure(['data' => ['id', 'url', 'thumb_url', 'width', 'height']]);
});

test('videos and pdfs are accepted but other files are not', function () {
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->post(route('media.store'), ['file' => UploadedFile::fake()->createWithContent('clip.mp4', str_repeat('v', 2048))])
        ->assertSessionHasNoErrors();

    $this->actingAs($editor)
        ->post(route('media.store'), ['file' => UploadedFile::fake()->createWithContent('report.pdf', '%PDF-1.4 test document')])
        ->assertSessionHasNoErrors();

    $this->actingAs($editor)
        ->post(route('media.store'), ['file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])
        ->assertSessionHasErrors('file');

    $this->actingAs($editor)
        ->post(route('media.store'), ['file' => UploadedFile::fake()->create('vector.svg', 10, 'image/svg+xml')])
        ->assertSessionHasErrors('file');

    expect(MediaFile::query()->pluck('type')->map->value->sort()->values()->all())->toBe(['document', 'video']);
});

test('images over the size limit are rejected', function () {
    config(['news.media.max_upload_kb' => 100]);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('media.store'), ['file' => UploadedFile::fake()->create('big.jpg', 200, 'image/jpeg')])
        ->assertSessionHasErrors('file');
});

test('the library lists, filters and browses media', function () {
    MediaFile::factory()->count(3)->create();
    MediaFile::factory()->create(['type' => MediaType::VIDEO, 'original_name' => 'interview.mp4']);
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->get(route('media.index', ['type' => 'video']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/media/Index')
            ->has('media.data', 1)
            ->where('media.data.0.original_name', 'interview.mp4'));

    $this->actingAs($editor)
        ->getJson(route('media.browse', ['search' => 'interview']))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('alt text and captions can be edited', function () {
    $media = MediaFile::factory()->create();

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->put(route('media.update', $media), [
            'alt' => ['bn' => 'নতুন বিবরণ', 'en' => 'New description'],
            'caption' => ['en' => 'A caption'],
            'credit' => 'AFP',
        ])
        ->assertRedirect();

    $media->refresh();

    expect($media->altText('bn'))->toBe('নতুন বিবরণ')
        ->and($media->captionText('en'))->toBe('A caption')
        ->and($media->credit)->toBe('AFP');
});

test('deleted media waits in trash with its files, and deleting it for good removes them', function () {
    $editor = makeUser(RoleService::EDITOR);
    $this->actingAs($editor)->post(route('media.store'), ['file' => UploadedFile::fake()->image('gone.jpg', 800, 600)]);
    $media = MediaFile::query()->sole();
    $paths = [$media->path, ...array_values($media->variants)];

    $this->actingAs($editor)->delete(route('media.destroy', $media))->assertRedirect();

    expect(MediaFile::query()->count())->toBe(0)
        ->and(MediaFile::onlyTrashed()->count())->toBe(1);
    Storage::disk('public')->assertExists($paths);

    $this->actingAs($editor)->post(route('media.restore', $media->id))->assertRedirect();
    expect(MediaFile::query()->count())->toBe(1);

    $this->actingAs($editor)->delete(route('media.destroy', $media))->assertRedirect();
    $this->actingAs($editor)->delete(route('media.force-destroy', $media->id))->assertRedirect();

    expect(MediaFile::withTrashed()->count())->toBe(0);

    foreach ($paths as $path) {
        Storage::disk('public')->assertMissing($path);
    }
});

test('media permissions are enforced', function () {
    $media = MediaFile::factory()->create();

    $this->actingAs(makeUser(RoleService::MODERATOR))->get(route('media.index'))->assertForbidden();

    $reporter = makeUser(RoleService::REPORTER);
    $this->actingAs($reporter)->get(route('media.index'))->assertOk();
    $this->actingAs($reporter)->delete(route('media.destroy', $media))->assertForbidden();
    $this->actingAs($reporter)->put(route('media.update', $media), ['credit' => 'x'])->assertForbidden();

    expect(MediaFile::query()->count())->toBe(1);
});

test('media:webp converts legacy non-webp images and prunes orphans', function () {
    $jpeg = UploadedFile::fake()->image('legacy.jpeg', 900, 600);
    $oldPath = 'media/2026/12/LEGACY01.jpeg';
    Storage::disk('public')->put($oldPath, (string) file_get_contents($jpeg->getRealPath()));
    Storage::disk('public')->put('media/2026/12/ORPHAN99.jpg', 'orphan');

    $media = MediaFile::factory()->create([
        'disk' => 'public',
        'path' => $oldPath,
        'original_name' => 'WhatsApp Photo.jpeg',
        'mime_type' => 'image/jpeg',
        'extension' => 'jpeg',
        'variants' => null,
    ]);

    $this->artisan('media:webp', ['--prune-orphans' => true])->assertSuccessful();

    $media->refresh();

    expect($media->path)->toBe('media/2026/12/LEGACY01.webp')
        ->and($media->extension)->toBe('webp')
        ->and($media->mime_type)->toBe('image/webp')
        ->and($media->original_name)->toBe('WhatsApp Photo.webp')
        ->and(array_keys($media->variants ?? []))->toBe(['thumb', 'card', 'hero', 'og']);

    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertMissing('media/2026/12/ORPHAN99.jpg');
    Storage::disk('public')->assertExists($media->path);

    foreach ($media->variants ?? [] as $variantPath) {
        Storage::disk('public')->assertExists($variantPath);
        expect($variantPath)->toEndWith('.webp');
    }
});
