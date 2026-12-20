<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();
            $table->string('bcp47', 16);
            $table->string('name', 64);
            $table->string('native_name', 64);
            $table->string('direction', 3)->default('ltr');
            $table->string('script', 16)->nullable();
            $table->string('font_stack', 32)->nullable();
            $table->string('number_system', 8)->nullable();
            $table->string('fallback_code', 8)->nullable();
            $table->string('status', 16)->default('editorial');
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['status', 'sort_order']);
        });

        $this->seedFromConfig();
    }

    public function down(): void
    {
        Schema::dropIfExists('languages');
    }

    /**
     * Carry the env/config locales over so existing installs keep working.
     */
    private function seedFromConfig(): void
    {
        /** @var list<string> $codes */
        $codes = config('news.locales', ['bn', 'en']);
        $default = (string) config('news.default_locale', $codes[0] ?? 'bn');

        $known = [
            'bn' => ['Bengali', 'Beng', 'bengali', 'beng'],
            'en' => ['English', 'Latn', 'latin', null],
        ];

        $now = now();

        foreach ($codes as $index => $code) {
            [$name, $script, $font, $digits] = $known[$code] ?? [strtoupper($code), null, null, null];

            DB::table('languages')->insert([
                'code' => $code,
                'bcp47' => (string) config("news.locale_languages.{$code}", $code),
                'name' => $name,
                'native_name' => (string) config("news.locale_names.{$code}", $name),
                'direction' => 'ltr',
                'script' => $script,
                'font_stack' => $font,
                'number_system' => $digits,
                'fallback_code' => null,
                'status' => 'active',
                'is_default' => $code === $default,
                'sort_order' => $index,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
