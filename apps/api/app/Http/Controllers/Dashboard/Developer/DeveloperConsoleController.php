<?php

namespace App\Http\Controllers\Dashboard\Developer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Dashboard\Developer\Concerns\RespondsWithConsoleErrors;
use App\Services\Developer\ArtisanRunner;
use App\Services\Developer\ConsoleException;
use App\Services\Developer\DeveloperActivity;
use App\Services\Developer\SqlRunner;
use App\Services\Developer\SystemOverview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Developer Console page plus its JSON tools (overview, SQL, Artisan, activity,
 * maintenance, caches). Guarded by the `developer` middleware.
 */
class DeveloperConsoleController extends Controller
{
    use RespondsWithConsoleErrors;

    public function __construct(protected DeveloperActivity $activity) {}

    public function index(): Response
    {
        return Inertia::render('dashboard/developer/Console', [
            'environment' => app()->environment(),
            'isProduction' => app()->isProduction(),
            'tools' => [
                'sqlWriteEnabled' => (bool) config('developer.sql.write_enabled'),
                'sqlMaxRows' => (int) config('developer.sql.max_rows'),
                'dbImportEnabled' => (bool) config('developer.database.import_enabled'),
                'dbUploadMaxMb' => (int) config('developer.database.upload_max_mb'),
            ],
        ]);
    }

    public function overview(SystemOverview $overview): JsonResponse
    {
        return response()->json($overview->snapshot());
    }

    public function sql(Request $request, SqlRunner $runner): JsonResponse
    {
        $data = $request->validate([
            'sql' => ['required', 'string'],
            'confirm_write' => ['sometimes', 'boolean'],
        ]);

        $sql = (string) $data['sql'];
        $started = microtime(true);
        $action = SqlRunner::isRead($sql) ? 'sql.read' : 'sql.write';

        try {
            $result = $runner->run($sql, (bool) ($data['confirm_write'] ?? false));
        } catch (\Throwable $e) {
            // Unconfirmed writes are a UI round-trip, not an action worth auditing.
            if (! $this->awaitsConfirmation($e)) {
                $this->activity->record($action, ['sql' => $sql], 'failed', $e->getMessage(), $this->elapsed($started));
            }

            return $this->consoleError($e);
        }

        $this->activity->record(
            $result['type'] === 'read' ? 'sql.read' : 'sql.write',
            array_filter([
                'sql' => $sql,
                'rows' => $result['row_count'] ?? null,
                'affected' => $result['affected'] ?? null,
            ], fn ($value) => $value !== null),
            durationMs: $result['duration_ms'],
        );

        return response()->json($result);
    }

    /**
     * Tables, or one table's columns, for the SQL editor sidebar.
     */
    public function schema(Request $request): JsonResponse
    {
        $table = $request->query('table');

        try {
            if (is_string($table) && $table !== '') {
                abort_unless(preg_match('/^[A-Za-z0-9_$.]+$/', $table) === 1, 404);

                return response()->json([
                    'table' => $table,
                    'columns' => collect(Schema::getColumns($table))
                        ->map(fn (array $column) => [
                            'name' => $column['name'],
                            'type' => $column['type'],
                            'nullable' => (bool) $column['nullable'],
                            'default' => $column['default'],
                        ])
                        ->values(),
                ]);
            }

            return response()->json([
                'tables' => collect(Schema::getTables(Schema::getCurrentSchemaListing()))
                    ->map(fn (array $t) => ['name' => $t['name'], 'size' => $t['size'] ?? null])
                    ->sortBy('name')
                    ->values(),
            ]);
        } catch (\Throwable $e) {
            return $this->consoleError($e);
        }
    }

    public function artisan(Request $request, ArtisanRunner $runner): JsonResponse
    {
        $data = $request->validate([
            'command' => ['required', 'string', 'max:2000'],
            'confirm' => ['nullable', 'string', 'max:255'],
        ]);

        $started = microtime(true);

        try {
            $result = $runner->run($data['command'], $data['confirm'] ?? null);
        } catch (\Throwable $e) {
            if (! $this->awaitsConfirmation($e)) {
                $this->activity->record('artisan', ['command' => $data['command']], 'failed', $e->getMessage(), $this->elapsed($started));
            }

            return $this->consoleError($e);
        }

        $this->activity->record(
            'artisan',
            ['command' => $result['command'], 'exit_code' => $result['exit_code'], 'output' => Str::limit($result['output'], 2000)],
            $result['exit_code'] === 0 ? 'success' : 'failed',
            durationMs: $result['duration_ms'],
        );

        return response()->json($result);
    }

    public function activity(Request $request): JsonResponse
    {
        return response()->json($this->activity->paginate(
            $request->string('action')->toString() ?: null,
            $request->string('status')->toString() ?: null,
            $request->string('search')->toString() ?: null,
            $request->integer('per_page', 25),
        ));
    }

    /**
     * Maintenance mode with a bypass secret, so the developer keeps access.
     */
    public function maintenance(Request $request): JsonResponse
    {
        $data = $request->validate(['enabled' => ['required', 'boolean']]);

        if ($data['enabled']) {
            $secret = Str::random(40);
            Artisan::call('down', ['--secret' => $secret, '--retry' => 60]);
            $this->activity->record('maintenance.down');

            // Visiting /{secret} sets the bypass cookie for this browser.
            return response()->json(['enabled' => true, 'bypass_url' => url($secret)]);
        }

        Artisan::call('up');
        $this->activity->record('maintenance.up');

        return response()->json(['enabled' => false]);
    }

    /**
     * Clear every framework cache plus the permission cache.
     */
    public function clearCaches(): JsonResponse
    {
        $started = microtime(true);
        Artisan::call('optimize:clear');
        $output = Artisan::output();
        Artisan::call('permission:cache-reset');
        $output .= Artisan::output();

        $this->activity->record('cache.clear', durationMs: $this->elapsed($started));

        return response()->json(['output' => $output]);
    }

    private function awaitsConfirmation(\Throwable $e): bool
    {
        return $e instanceof ConsoleException && ($e->extra['requires_confirmation'] ?? false);
    }

    private function elapsed(float $started): int
    {
        return (int) round((microtime(true) - $started) * 1000);
    }
}
