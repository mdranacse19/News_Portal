<?php

use App\Models\User;
use App\Services\Developer\SqlRunner;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->developer = makeDeveloper();
    $this->withSession(['auth.password_confirmed_at' => time()]);
});

test('the splitter ignores semicolons in strings and comments', function () {
    expect(SqlRunner::split("SELECT ';' AS a; -- c;\n/* x; */ SELECT 2;"))->toHaveCount(2)
        ->and(SqlRunner::split('SELECT "a;b"'))->toHaveCount(1)
        ->and(SqlRunner::split('-- only a comment;'))->toBe([])
        ->and(SqlRunner::split('SELECT $$a;b$$'))->toHaveCount(1);
});

test('statements are classified as read or write', function () {
    expect(SqlRunner::isRead('select 1'))->toBeTrue()
        ->and(SqlRunner::isRead("  -- note\n WITH x AS (SELECT 1) SELECT * FROM x"))->toBeTrue()
        ->and(SqlRunner::isRead('SHOW TABLES'))->toBeTrue()
        ->and(SqlRunner::isRead('UPDATE users SET name = 1'))->toBeFalse()
        ->and(SqlRunner::isRead("SELECT * INTO OUTFILE '/tmp/x' FROM users"))->toBeFalse()
        ->and(SqlRunner::isRead('PRAGMA writable_schema = 1'))->toBeFalse();
});

test('reads cannot smuggle writes past the classifier', function () {
    expect(SqlRunner::isRead("SELECT * FROM users /*! INTO OUTFILE '/tmp/x' */"))->toBeFalse()
        ->and(SqlRunner::isRead('/*!50000 DROP TABLE users */ SELECT 1'))->toBeFalse()
        ->and(SqlRunner::isRead("SELECT LOAD_FILE('/etc/passwd')"))->toBeFalse()
        ->and(SqlRunner::isRead('WITH old AS (SELECT id FROM users) DELETE FROM users WHERE id IN (SELECT id FROM old)'))->toBeFalse()
        ->and(SqlRunner::isRead('SELECT 1 /* plain comment */'))->toBeTrue()
        ->and(SqlRunner::isRead('WITH a AS (SELECT 1) SELECT * FROM a'))->toBeTrue();
});

test('a smuggled write is refused while writes are disabled', function () {
    config(['developer.sql.write_enabled' => false]);

    $this->actingAs($this->developer)
        ->postJson(route('developer.sql'), ['sql' => 'WITH x AS (SELECT 1) DELETE FROM users'])
        ->assertForbidden();

    expect(User::query()->count())->toBe(1);
});

test('a read query returns columns and rows and is audited', function () {
    User::factory()->count(3)->create();

    $this->actingAs($this->developer)
        ->postJson(route('developer.sql'), ['sql' => 'SELECT id, email FROM users ORDER BY id'])
        ->assertOk()
        ->assertJsonPath('type', 'read')
        ->assertJsonPath('columns', ['id', 'email'])
        ->assertJsonPath('row_count', 4)
        ->assertJsonPath('truncated', false);

    expect(Activity::query()->where('log_name', 'developer')->where('event', 'sql.read')->exists())->toBeTrue();
});

test('reads are capped at the row limit', function () {
    config(['developer.sql.max_rows' => 2]);
    User::factory()->count(3)->create();

    $this->actingAs($this->developer)
        ->postJson(route('developer.sql'), ['sql' => 'SELECT id FROM users'])
        ->assertOk()
        ->assertJsonPath('row_count', 2)
        ->assertJsonPath('truncated', true);
});

test('only one statement may run at a time', function () {
    $this->actingAs($this->developer)
        ->postJson(route('developer.sql'), ['sql' => 'SELECT 1; SELECT 2'])
        ->assertStatus(422);
});

test('sql errors are returned to the developer', function () {
    $this->actingAs($this->developer)
        ->postJson(route('developer.sql'), ['sql' => 'SELECT * FROM table_that_does_not_exist'])
        ->assertStatus(422)
        ->assertJsonPath('message', fn ($message) => str_contains($message, 'table_that_does_not_exist'));
});

test('writes are refused while disabled', function () {
    config(['developer.sql.write_enabled' => false]);

    $this->actingAs($this->developer)
        ->postJson(route('developer.sql'), ['sql' => "UPDATE users SET name = 'x'", 'confirm_write' => true])
        ->assertForbidden();
});

test('writes need confirmation, then run', function () {
    config(['developer.sql.write_enabled' => true]);
    $user = User::factory()->create(['name' => 'Before']);

    $this->actingAs($this->developer)
        ->postJson(route('developer.sql'), ['sql' => "UPDATE users SET name = 'After' WHERE id = {$user->id}"])
        ->assertStatus(422)
        ->assertJsonPath('requires_confirmation', true);

    expect($user->fresh()->name)->toBe('Before');

    $this->actingAs($this->developer)
        ->postJson(route('developer.sql'), ['sql' => "UPDATE users SET name = 'After' WHERE id = {$user->id}", 'confirm_write' => true])
        ->assertOk()
        ->assertJsonPath('type', 'write')
        ->assertJsonPath('affected', 1);

    expect($user->fresh()->name)->toBe('After');
});

test('artisan runs a command and returns its output', function () {
    $this->actingAs($this->developer)
        ->postJson(route('developer.artisan'), ['command' => 'php artisan inspire'])
        ->assertOk()
        ->assertJsonPath('exit_code', 0)
        ->assertJsonPath('command', 'inspire --no-interaction');

    expect(Activity::query()->where('log_name', 'developer')->where('event', 'artisan')->exists())->toBeTrue();
});

test('blocked artisan commands are refused', function () {
    $this->actingAs($this->developer)
        ->postJson(route('developer.artisan'), ['command' => 'about'])
        ->assertForbidden();

    $this->actingAs($this->developer)
        ->postJson(route('developer.artisan'), ['command' => 'tinker'])
        ->assertForbidden();

    $this->actingAs($this->developer)
        ->postJson(route('developer.artisan'), ['command' => 'key:generate --force'])
        ->assertForbidden();
});

test('unknown artisan commands are reported', function () {
    $this->actingAs($this->developer)
        ->postJson(route('developer.artisan'), ['command' => 'no:such-command'])
        ->assertNotFound();
});

test('destructive artisan commands need the name typed back', function () {
    $this->actingAs($this->developer)
        ->postJson(route('developer.artisan'), ['command' => 'migrate:fresh'])
        ->assertStatus(422)
        ->assertJsonPath('requires_confirmation', true)
        ->assertJsonPath('command_name', 'migrate:fresh');

    $this->actingAs($this->developer)
        ->postJson(route('developer.artisan'), ['command' => 'migrate:fresh', 'confirm' => 'nope'])
        ->assertStatus(422);
});

test('schema lists tables and columns', function () {
    $this->actingAs($this->developer)
        ->getJson(route('developer.schema'))
        ->assertOk()
        ->assertJsonFragment(['name' => 'users']);

    $this->actingAs($this->developer)
        ->getJson(route('developer.schema', ['table' => 'users']))
        ->assertOk()
        ->assertJsonFragment(['name' => 'email']);
});
