<?php

namespace App\Http\Controllers\Dashboard\Developer;

use App\Http\Controllers\Controller;
use App\Services\Developer\DeveloperActivity;
use App\Services\Developer\LogReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Laravel log files (storage/logs) for the Developer Console.
 */
class DeveloperLogController extends Controller
{
    public function __construct(
        protected LogReader $logs,
        protected DeveloperActivity $activity,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(['files' => $this->logs->files(), 'levels' => LogReader::LEVELS]);
    }

    public function show(Request $request, string $file): JsonResponse
    {
        return response()->json($this->logs->read(
            $file,
            $request->string('level')->toString() ?: null,
            $request->string('search')->toString() ?: null,
        ));
    }

    public function download(string $file): BinaryFileResponse
    {
        $path = $this->logs->path($file);
        $this->activity->record('logs.download', ['file' => $file]);

        return response()->download($path, $file, ['Content-Type' => 'text/plain']);
    }

    public function clear(string $file): JsonResponse
    {
        $this->logs->clear($file);
        $this->activity->record('logs.clear', ['file' => $file]);

        return response()->json(['files' => $this->logs->files()]);
    }
}
