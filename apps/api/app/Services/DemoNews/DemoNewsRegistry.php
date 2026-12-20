<?php

namespace App\Services\DemoNews;

use App\Models\Setting;

/**
 * Remembers which rows `news:seed-demo` created, so re-runs skip them and
 * `--purge` removes only those rows. Stored as one settings row
 * (group `demo_content`, key `registry`).
 */
class DemoNewsRegistry
{
    public const GROUP = 'demo_content';

    public const KEY = 'registry';

    public const TYPES = [
        'articles', 'authors', 'tags', 'categories', 'media', 'galleries',
        'banners', 'advertisements', 'breaking', 'sections', 'messages',
    ];

    /**
     * @var array<string, array<string, int>>
     */
    private array $entries;

    public function __construct()
    {
        $this->entries = self::load();
    }

    public function id(string $type, string $key): ?int
    {
        return $this->entries[$type][$key] ?? null;
    }

    public function has(string $type, string $key): bool
    {
        return isset($this->entries[$type][$key]);
    }

    public function add(string $type, string $key, int $id): void
    {
        $this->entries[$type][$key] = $id;
    }

    public function forget(string $type, string $key): void
    {
        unset($this->entries[$type][$key]);
    }

    /**
     * @return array<string, int>
     */
    public function all(string $type): array
    {
        return $this->entries[$type] ?? [];
    }

    public function count(string $type): int
    {
        return count($this->entries[$type] ?? []);
    }

    public function isEmpty(): bool
    {
        foreach ($this->entries as $ids) {
            if ($ids !== []) {
                return false;
            }
        }

        return true;
    }

    public function save(): void
    {
        $entries = array_filter($this->entries, fn (array $ids): bool => $ids !== []);

        if ($entries === []) {
            Setting::query()->where('group', self::GROUP)->where('key', self::KEY)->get()->each->delete();

            return;
        }

        Setting::put(self::GROUP, self::KEY, $entries);
    }

    /**
     * Read straight from the table: the settings cache may be stale inside a long run.
     *
     * @return array<string, array<string, int>>
     */
    private static function load(): array
    {
        $raw = Setting::query()->where('group', self::GROUP)->where('key', self::KEY)->first()?->value;
        $entries = [];

        foreach (self::TYPES as $type) {
            $entries[$type] = [];

            foreach ((is_array($raw) && is_array($raw[$type] ?? null) ? $raw[$type] : []) as $key => $id) {
                if (is_numeric($id)) {
                    $entries[$type][(string) $key] = (int) $id;
                }
            }
        }

        return $entries;
    }
}
