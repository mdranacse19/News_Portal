<?php

use App\Support\SafeFileName;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->developer = makeDeveloper();
    $this->withSession(['auth.password_confirmed_at' => time()]);
});

test('file names that could escape their folder are rejected', function () {
    expect(SafeFileName::isValid('dump.sql'))->toBeTrue()
        ->and(SafeFileName::isValid('../.env'))->toBeFalse()
        ->and(SafeFileName::isValid('.env'))->toBeFalse()
        ->and(SafeFileName::isValid('a/b.sql'))->toBeFalse()
        ->and(SafeFileName::isValid('a b.sql'))->toBeFalse()
        ->and(SafeFileName::sanitize('../my dump (1).sql'))->toBe('my_dump_1_.sql');
});

test('a sql dump can be uploaded, listed and deleted', function () {
    Storage::fake('local');

    $response = $this->actingAs($this->developer)
        ->post(route('developer.dumps.store'), [
            'file' => UploadedFile::fake()->createWithContent('backup.sql', 'SELECT 1;'),
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    $file = $response->json('file');
    expect($file)->toEndWith('_backup.sql');

    $this->actingAs($this->developer)
        ->getJson(route('developer.dumps.index'))
        ->assertOk()
        ->assertJsonPath('dumps.0.file', $file);

    $this->actingAs($this->developer)
        ->deleteJson(route('developer.dumps.destroy', $file))
        ->assertOk()
        ->assertJsonPath('dumps', []);
});

test('a zip upload keeps the sql file inside it', function () {
    Storage::fake('local');

    $zipPath = tempnam(sys_get_temp_dir(), 'zip');
    $zip = new ZipArchive;
    $zip->open($zipPath, ZipArchive::OVERWRITE);
    $zip->addFromString('__MACOSX/._data.sql', 'junk');
    $zip->addFromString('db-dumps/data.sql', 'SELECT 1;');
    $zip->close();

    $response = $this->actingAs($this->developer)
        ->post(route('developer.dumps.store'), [
            'file' => new UploadedFile($zipPath, 'export.zip', 'application/zip', null, true),
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    $file = $response->json('file');
    expect($file)->toEndWith('_export.sql')
        ->and(Storage::disk('local')->get('db-dumps/'.$file))->toBe('SELECT 1;');
});

test('other file types are refused', function () {
    Storage::fake('local');

    $this->actingAs($this->developer)
        ->post(route('developer.dumps.store'), [
            'file' => UploadedFile::fake()->createWithContent('script.php', '<?php'),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);
});

test('php or html content renamed as sql is refused', function () {
    Storage::fake('local');

    $this->actingAs($this->developer)
        ->post(route('developer.dumps.store'), [
            'file' => UploadedFile::fake()->createWithContent('fake.sql', '<?php echo "not sql";'),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);

    $this->actingAs($this->developer)
        ->post(route('developer.dumps.store'), [
            'file' => UploadedFile::fake()->createWithContent('page.sql', '<!doctype html><html></html>'),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);
});

test('import is refused while disabled and needs IMPORT typed', function () {
    Storage::fake('local');
    Storage::disk('local')->put('db-dumps/20260101_000000_x.sql', 'SELECT 1;');

    $this->actingAs($this->developer)
        ->postJson(route('developer.dumps.import', '20260101_000000_x.sql'), ['confirm' => 'yes'])
        ->assertStatus(422);

    config(['developer.database.import_enabled' => false]);

    $this->actingAs($this->developer)
        ->postJson(route('developer.dumps.import', '20260101_000000_x.sql'), ['confirm' => 'IMPORT'])
        ->assertForbidden();
});

test('mysql client shell commands in dumps are refused before import', function () {
    Storage::fake('local');
    config(['developer.database.import_enabled' => true]);
    Storage::disk('local')->put('db-dumps/20260101_000000_shell.sql', "SELECT 1;\n  \\! id\n");
    Storage::disk('local')->put('db-dumps/20260101_000001_system.sql.gz', gzencode("SELECT 1;\n\tSyStEm id\n"));

    $this->actingAs($this->developer)
        ->postJson(route('developer.dumps.import', '20260101_000000_shell.sql'), ['confirm' => 'IMPORT', 'skip_backup' => true])
        ->assertStatus(422)
        ->assertJsonPath('message', fn (string $message) => str_contains($message, 'shell command'));

    $this->actingAs($this->developer)
        ->postJson(route('developer.dumps.import', '20260101_000001_system.sql.gz'), ['confirm' => 'IMPORT', 'skip_backup' => true])
        ->assertStatus(422)
        ->assertJsonPath('message', fn (string $message) => str_contains($message, 'shell command'));
});

test('missing or unsafe dump names are not found', function () {
    Storage::fake('local');

    $this->actingAs($this->developer)
        ->deleteJson(route('developer.dumps.destroy', 'nope.sql'))
        ->assertNotFound();

    $this->actingAs($this->developer)
        ->deleteJson('/dashboard/developer/database/dumps/..%2F.env')
        ->assertNotFound();
});

test('logs can be listed, read, filtered and cleared', function () {
    $file = 'developer-test-'.uniqid().'.log';
    $path = storage_path('logs/'.$file);

    file_put_contents($path, implode("\n", [
        '[2026-12-05 10:00:00] testing.INFO: First message',
        '[2026-12-05 10:01:00] testing.ERROR: Something broke {"exception":"x"}',
        '#0 /app/file.php(10): trace line',
        '',
    ]));

    try {
        $this->actingAs($this->developer)
            ->getJson(route('developer.logs.index'))
            ->assertOk()
            ->assertJsonFragment(['file' => $file]);

        $this->actingAs($this->developer)
            ->getJson(route('developer.logs.show', $file))
            ->assertOk()
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('entries.0.level', 'error')
            ->assertJsonPath('entries.0.context', '#0 /app/file.php(10): trace line');

        $this->actingAs($this->developer)
            ->getJson(route('developer.logs.show', ['file' => $file, 'level' => 'info']))
            ->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.message', 'First message');

        $this->actingAs($this->developer)
            ->deleteJson(route('developer.logs.clear', $file))
            ->assertOk();

        expect(file_get_contents($path))->toBe('');
    } finally {
        @unlink($path);
    }
});

test('log names that are not log files are not found', function () {
    $this->actingAs($this->developer)
        ->getJson('/dashboard/developer/logs/..%2F..%2F.env')
        ->assertNotFound();
});

test('backups can be listed and created from the console', function () {
    Storage::fake('local');
    config([
        'backup.backup.name' => 'news-portal',
        'backup.backup.destination.disks' => ['local'],
    ]);
    Storage::disk('local')->put('news-portal/2026-10-05-12-00-00.zip', 'dump');

    $this->actingAs($this->developer)
        ->getJson(route('developer.backups.index'))
        ->assertOk()
        ->assertJsonPath('backups.0.file', '2026-10-05-12-00-00.zip');

    $this->actingAs($this->developer)
        ->deleteJson(route('developer.backups.destroy', '2026-10-05-12-00-00.zip'))
        ->assertOk()
        ->assertJsonPath('backups', []);
});
