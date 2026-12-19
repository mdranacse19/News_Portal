<?php

namespace App\Services\Developer;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;
use Symfony\Component\Console\Exception\CommandNotFoundException;

/**
 * Runs an Artisan command line from the Developer Console.
 *
 * Only explicitly allowed commands may run from the browser. Destructive ones
 * need the command name typed back as confirmation. Every run is non-interactive
 * and its output is capped.
 */
class ArtisanRunner
{
    public function __construct(protected Kernel $artisan) {}

    /**
     * @return array{command: string, exit_code: int, output: string, truncated: bool, duration_ms: int}
     *
     * @throws ConsoleException
     */
    public function run(string $commandLine, ?string $confirm = null): array
    {
        $commandLine = trim(preg_replace('/^\s*(php\s+)?artisan\s+/i', '', $commandLine) ?? '');

        if ($commandLine === '' || strlen($commandLine) > 2000) {
            throw new ConsoleException(__('Enter an Artisan command.'));
        }

        if (preg_match('/[\r\n]/', $commandLine)) {
            throw new ConsoleException(__('Run one command at a time.'));
        }

        $name = strtolower(strtok($commandLine, " \t") ?: '');

        if (! array_key_exists($name, $this->artisan->all())) {
            throw new ConsoleException(__('Command ":name" is not defined.', ['name' => $name]), 404);
        }

        if (! $this->matches($name, $this->patterns('allowed'))) {
            throw new ConsoleException(__('":name" cannot be run from the browser.', ['name' => $name]), 403);
        }

        if ($this->matches($name, $this->patterns('blocked'))) {
            throw new ConsoleException(__('":name" cannot be run from the browser.', ['name' => $name]), 403);
        }

        if ($this->requiresConfirmation($name) && trim((string) $confirm) !== $name) {
            throw new ConsoleException(
                __('":name" is destructive. Type the command name to confirm.', ['name' => $name]),
                422,
                ['requires_confirmation' => true, 'command_name' => $name],
            );
        }

        if (! preg_match('/(^|\s)(--no-interaction|-n)(\s|$)/', $commandLine)) {
            $commandLine .= ' --no-interaction';
        }

        @set_time_limit(0);
        $started = microtime(true);

        try {
            $exitCode = $this->artisan->call($commandLine);
            $output = $this->artisan->output();
        } catch (CommandNotFoundException $e) {
            throw new ConsoleException($e->getMessage(), 404);
        } catch (\Throwable $e) {
            $exitCode = 1;
            $output = get_class($e).': '.$e->getMessage();
        }

        $max = (int) config('developer.artisan.max_output_bytes', 200 * 1024);
        $truncated = strlen($output) > $max;

        return [
            'command' => $commandLine,
            'exit_code' => (int) $exitCode,
            'output' => $truncated ? substr($output, 0, $max)."\n… output truncated" : $output,
            'truncated' => $truncated,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
        ];
    }

    public function requiresConfirmation(string $name): bool
    {
        return $this->matches($name, $this->patterns('confirm_required'));
    }

    /**
     * @return list<string>
     */
    private function patterns(string $key): array
    {
        return array_values(array_filter(
            (array) config("developer.artisan.{$key}", []),
            fn (mixed $pattern): bool => is_string($pattern) && $pattern !== '',
        ));
    }

    /**
     * @param  list<string>  $patterns  exact names or "prefix:*" wildcards
     */
    private function matches(string $name, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (Str::is(strtolower($pattern), $name)) {
                return true;
            }
        }

        return false;
    }
}
