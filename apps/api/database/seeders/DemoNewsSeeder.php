<?php

namespace Database\Seeders;

use App\Services\DemoNews\DemoNewsGenerator;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * `php artisan db:seed --class=DemoNewsSeeder` runs the same generator as
 * `php artisan news:seed-demo` with its defaults.
 */
class DemoNewsSeeder extends Seeder
{
    public function run(DemoNewsGenerator $generator): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo news must never be seeded in production.');
        }

        $generator->seed([], fn (string $line) => $this->command?->warn($line));
    }
}
