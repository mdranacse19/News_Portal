<?php

use App\Models\MediaFile;
use App\Services\RoleService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->editor = makeUser(RoleService::EDITOR);
});

function jpegBytes(): string
{
    $image = imagecreatetruecolor(4, 4);
    ob_start();
    imagejpeg($image);

    return (string) ob_get_clean();
}

/**
 * Fake uploads report a MIME type from their name; this one is detected from
 * its contents, like a real browser upload.
 */
function uploadWithContents(string $name, string $contents): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'upload');
    file_put_contents($path, $contents);

    return new UploadedFile($path, $name, null, null, true);
}

test('a real image with a script extension is refused', function () {
    $this->actingAs($this->editor)
        ->post(route('media.store'), ['file' => uploadWithContents('shell.php', jpegBytes())])
        ->assertSessionHasErrors('file');

    $this->actingAs($this->editor)
        ->post(route('media.store'), ['file' => uploadWithContents('photo.jpg.phtml', jpegBytes())])
        ->assertSessionHasErrors('file');

    expect(MediaFile::query()->count())->toBe(0);
});

test('a script renamed to an image extension is refused', function () {
    $this->actingAs($this->editor)
        ->post(route('media.store'), ['file' => uploadWithContents('photo.jpg', '<?php system($_GET["c"]); ?>')])
        ->assertSessionHasErrors('file');

    expect(MediaFile::query()->count())->toBe(0);
});

test('contents must match the kind of file the extension claims', function () {
    $pdf = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF";

    $this->actingAs($this->editor)
        ->post(route('media.store'), ['file' => uploadWithContents('photo.jpg', $pdf)])
        ->assertSessionHasErrors(['file' => 'The file contents do not match its extension.']);

    $this->actingAs($this->editor)
        ->post(route('media.store'), ['file' => uploadWithContents('report.pdf', $pdf)])
        ->assertSessionHasNoErrors();
});

test('oversized image dimensions are refused before decoding', function () {
    config(['news.media.max_pixels' => 1000]);

    $this->actingAs($this->editor)
        ->post(route('media.store'), ['file' => UploadedFile::fake()->image('huge.png', 100, 100)])
        ->assertSessionHasErrors(['file' => 'The image dimensions are too large.']);
});

test('stored files always keep an allowlisted extension and convert images to webp', function () {
    $this->actingAs($this->editor)
        ->post(route('media.store'), ['file' => UploadedFile::fake()->image('Photo.JPG', 40, 30)])
        ->assertSessionHasNoErrors();

    $image = MediaFile::query()->sole();
    expect($image->path)->toEndWith('.webp')
        ->and($image->mime_type)->toBe('image/webp');

    $pdf = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF";

    $this->actingAs($this->editor)
        ->post(route('media.store'), ['file' => uploadWithContents('Report.PDF', $pdf)])
        ->assertSessionHasNoErrors();

    expect(MediaFile::query()->where('extension', 'pdf')->exists())->toBeTrue();
});

test('private media is served through expiring urls', function () {
    config(['news.media.disk' => 'local', 'news.media.visibility' => 'private', 'news.media.signed_url_ttl' => 30]);
    Storage::fake('local');

    $this->actingAs($this->editor)
        ->post(route('media.store'), ['file' => UploadedFile::fake()->image('secret.jpg', 40, 30)])
        ->assertSessionHasNoErrors();

    $media = MediaFile::query()->sole();

    parse_str((string) parse_url($media->url(), PHP_URL_QUERY), $query);
    parse_str((string) parse_url($media->variantUrl('thumb'), PHP_URL_QUERY), $thumbQuery);

    expect((int) $query['expiration'])->toBeBetween(now()->addMinutes(29)->timestamp, now()->addMinutes(31)->timestamp)
        ->and($thumbQuery)->toHaveKey('expiration');
});

test('public media keeps plain urls', function () {
    $this->actingAs($this->editor)
        ->post(route('media.store'), ['file' => UploadedFile::fake()->image('open.jpg', 40, 30)])
        ->assertSessionHasNoErrors();

    expect(MediaFile::query()->sole()->url())->not->toContain('expiration');
});
