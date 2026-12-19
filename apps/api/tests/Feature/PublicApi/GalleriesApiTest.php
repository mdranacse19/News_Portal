<?php

use App\Models\Gallery;
use App\Models\MediaFile;

test('published galleries are listed and filtered by type', function () {
    $photos = Gallery::factory()->published()->create(['cover_media_id' => MediaFile::factory()->create()->id]);
    $photos->items()->create(['media_file_id' => MediaFile::factory()->create()->id, 'sort_order' => 1]);
    $photos->items()->create(['media_file_id' => MediaFile::factory()->create()->id, 'sort_order' => 2]);
    $videos = Gallery::factory()->published()->video()->create();
    Gallery::factory()->create();

    $this->getJson('/api/v1/galleries?locale=en')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.pagination.total', 2);

    $this->getJson('/api/v1/galleries?locale=en&type=photo')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $photos->id)
        ->assertJsonPath('data.0.item_count', 2)
        ->assertJsonPath('data.0.url', '/en/gallery/'.$photos->translation('en')->slug)
        ->assertJsonMissingPath('data.0.items');

    $this->getJson('/api/v1/galleries?locale=en&type=video')->assertJsonPath('data.0.id', $videos->id);
    $this->getJson('/api/v1/galleries?type=audio')->assertUnprocessable();
});

test('a gallery page lists photos and videos in order', function () {
    $gallery = Gallery::factory()->published()->create();
    $photo = MediaFile::factory()->create();
    $gallery->items()->create([
        'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        'video_provider' => 'youtube',
        'video_id' => 'dQw4w9WgXcQ',
        'sort_order' => 2,
    ]);
    $gallery->items()->create([
        'media_file_id' => $photo->id,
        'caption' => ['bn' => 'নদীর তীরে', 'en' => 'On the riverbank'],
        'sort_order' => 1,
    ]);
    $slug = $gallery->translation('en')->slug;

    $this->getJson("/api/v1/galleries/{$slug}?locale=en")
        ->assertOk()
        ->assertJsonPath('data.item_count', 2)
        ->assertJsonPath('data.items.0.type', 'image')
        ->assertJsonPath('data.items.0.caption', 'On the riverbank')
        ->assertJsonPath('data.items.0.image.alt', 'Image description')
        ->assertJsonPath('data.items.1.type', 'video')
        ->assertJsonPath('data.items.1.video.embed_url', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->assertJsonPath('data.alternates.en', "/en/gallery/{$slug}")
        ->assertJsonPath('meta.seo.canonical', "http://localhost:3000/en/gallery/{$slug}");

    $draft = Gallery::factory()->create();
    $this->getJson('/api/v1/galleries/'.$draft->translation('en')->slug.'?locale=en')->assertNotFound();
});
