<?php

namespace App\Http\Controllers\Dashboard\Developer\Concerns;

use App\Services\Developer\ConsoleException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;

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

        report($e);

        return response()->json(['message' => $e->getMessage()], 500);
    }
}
