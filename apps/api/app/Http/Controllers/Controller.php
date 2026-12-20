<?php

namespace App\Http\Controllers;

use Inertia\Inertia;

abstract class Controller
{
    /**
     * @param  'success'|'info'|'warning'|'error'  $type
     * @param  array{label: string, url: string}|null  $action  link shown on the toast, opened in a new tab
     */
    protected function toast(string $message, string $type = 'success', ?array $action = null): void
    {
        Inertia::flash('toast', array_filter([
            'type' => $type,
            'message' => $message,
            'action' => $action,
        ]));
    }
}
