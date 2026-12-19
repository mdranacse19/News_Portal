<?php

namespace App\Http\Controllers\Dashboard\Developer\Concerns;

use App\Services\Developer\ConsoleException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

trait RespondsWithConsoleErrors
{
    /**
     * JSON error for the console: the developer needs the real message (e.g. SQL errors).
     */
    protected function consoleError(\Throwable $e): JsonResponse
    {
        if ($e instanceof ConsoleException) {
            return response()->json(['message' => $e->getMessage(), ...$e->extra], $e->status);
        }

        if ($e instanceof QueryException) {
            return response()->json(['message' => $e->getPrevious()?->getMessage() ?? $e->getMessage()], 422);
        }

        // Reads go through PDO directly, so their SQL errors arrive unwrapped.
        if ($e instanceof \PDOException) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        // abort(404) from a service, e.g. an unknown backup file.
        if ($e instanceof HttpExceptionInterface) {
            return response()->json(['message' => $e->getMessage() ?: __('Not found.')], $e->getStatusCode());
        }

        report($e);

        return response()->json(['message' => $e->getMessage()], 500);
    }
}
