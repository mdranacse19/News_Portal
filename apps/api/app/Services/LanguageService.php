<?php

namespace App\Services;

use App\Enums\LanguageStatus;
use App\Models\Article;
use App\Models\Language;
use App\Services\PublicApi\PublicCache;
use App\Support\LanguageRegistry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Lifecycle rules for content languages. Translations are never deleted here:
 * a language with content can only be archived, which hides it but keeps data.
 */
class LanguageService
{
    /**
     * Tables that store rows per language code.
     *
     * @var array<string, string>
     */
    public const LOCALE_TABLES = [
        'article_translations' => 'Articles',
        'category_translations' => 'Categories',
        'tag_translations' => 'Tags',
        'author_translations' => 'Authors',
        'gallery_translations' => 'Galleries',
        'breaking_news_translations' => 'Breaking news',
        'banners' => 'Banners',
        'advertisements' => 'Advertisements',
        'seo_defaults' => 'SEO defaults',
        'contact_messages' => 'Contact messages',
        'interface_translations' => 'Interface text',
    ];

    public const REBUILD_FLAG = 'news.languages.rebuild_required';

    /**
     * Row counts per language code and table.
     *
     * @return array<string, array<string, int>>
     */
    public function usage(): array
    {
        $usage = [];

        foreach (array_keys(self::LOCALE_TABLES) as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            /** @var array<string, int> $counts */
            $counts = DB::table($table)
                ->whereNotNull('locale')
                ->select('locale', DB::raw('count(*) as total'))
                ->groupBy('locale')
                ->pluck('total', 'locale')
                ->map(fn (mixed $total): int => (int) $total)
                ->all();

            foreach ($counts as $locale => $total) {
                $usage[(string) $locale][$table] = $total;
            }
        }

        return $usage;
    }

    public function usageCount(string $code): int
    {
        return array_sum($this->usage()[$code] ?? []);
    }

    /**
     * Share of (non-deleted) articles translated into each language, 0–100.
     *
     * @return array<string, int>
     */
    public function articleCoverage(): array
    {
        $total = Article::query()->count();

        if ($total === 0) {
            return [];
        }

        return DB::table('article_translations')
            ->join('articles', 'articles.id', '=', 'article_translations.article_id')
            ->whereNull('articles.deleted_at')
            ->select('article_translations.locale', DB::raw('count(distinct article_translations.article_id) as total'))
            ->groupBy('article_translations.locale')
            ->pluck('total', 'locale')
            ->map(fn (mixed $count): int => (int) round(((int) $count / $total) * 100))
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Language
    {
        return DB::transaction(function () use ($data): Language {
            $language = Language::query()->create([
                ...$data,
                'is_default' => false,
                'sort_order' => ((int) Language::query()->max('sort_order')) + 1,
            ]);

            if ($language->status === LanguageStatus::ACTIVE) {
                $this->markRebuildRequired();
            }

            return $language;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Language $language, array $data): Language
    {
        $code = (string) ($data['code'] ?? $language->code);
        $status = $data['status'] instanceof LanguageStatus
            ? $data['status']
            : LanguageStatus::from((string) ($data['status'] ?? $language->status->value));

        if ($code !== $language->code && $this->usageCount($language->code) > 0) {
            throw ValidationException::withMessages([
                'code' => 'The code can\'t change while content exists in this language. Archive it and add a new language instead.',
            ]);
        }

        if ($language->is_default && $status !== LanguageStatus::ACTIVE) {
            throw ValidationException::withMessages([
                'status' => 'The default language must stay active. Choose another default first.',
            ]);
        }

        $publicChanged = $code !== $language->code
            || $status->isPublic() !== $language->status->isPublic()
            || ($data['direction'] ?? $language->direction) !== $language->direction;

        DB::transaction(function () use ($language, $data, $code, $status): void {
            $previous = $language->code;

            $language->update([...$data, 'code' => $code, 'status' => $status]);

            if ($previous !== $code) {
                Language::query()->where('fallback_code', $previous)->update(['fallback_code' => $code]);
            }
        });

        if ($publicChanged) {
            $this->markRebuildRequired();
        }

        return $language->refresh();
    }

    public function makeDefault(Language $language): void
    {
        if ($language->status !== LanguageStatus::ACTIVE) {
            throw ValidationException::withMessages([
                'language' => 'Only an active language can be the default.',
            ]);
        }

        if ($language->is_default) {
            return;
        }

        DB::transaction(function () use ($language): void {
            Language::query()->where('is_default', true)->update(['is_default' => false]);
            $language->update(['is_default' => true, 'fallback_code' => null]);
        });

        $this->markRebuildRequired();
    }

    public function delete(Language $language): void
    {
        if ($language->is_default) {
            throw ValidationException::withMessages([
                'language' => 'The default language can\'t be removed.',
            ]);
        }

        if ($this->usageCount($language->code) > 0) {
            throw ValidationException::withMessages([
                'language' => "{$language->name} still has content. Archive it instead; archiving hides it and keeps every translation.",
            ]);
        }

        $wasPublic = $language->status->isPublic();

        DB::transaction(function () use ($language): void {
            Language::query()->where('fallback_code', $language->code)->update(['fallback_code' => null]);
            $language->delete();
        });

        if ($wasPublic) {
            $this->markRebuildRequired();
        }
    }

    /**
     * @param  list<int>  $ids
     */
    public function reorder(array $ids): void
    {
        DB::transaction(function () use ($ids): void {
            foreach ($ids as $position => $id) {
                Language::query()->whereKey($id)->update(['sort_order' => $position]);
            }
        });

        app(LanguageRegistry::class)->flush();
        app(PublicCache::class)->flush([PublicCache::ROOT]);
    }

    public function rebuildRequired(): bool
    {
        return (bool) Cache::get(self::REBUILD_FLAG, false);
    }

    public function deployHookConfigured(): bool
    {
        return filled(config('news.frontend_deploy_hook'));
    }

    /**
     * Calls the public site's deploy hook so new URL prefixes are generated.
     */
    public function triggerRebuild(): bool
    {
        $hook = (string) config('news.frontend_deploy_hook');

        if ($hook === '') {
            return false;
        }

        try {
            $ok = Http::timeout(10)->post($hook, ['reason' => 'languages-changed'])->successful();
        } catch (Throwable $exception) {
            Log::warning('Frontend deploy hook failed.', ['error' => $exception->getMessage()]);

            return false;
        }

        if ($ok) {
            Cache::forget(self::REBUILD_FLAG);
        }

        return $ok;
    }

    public function dismissRebuild(): void
    {
        Cache::forget(self::REBUILD_FLAG);
    }

    private function markRebuildRequired(): void
    {
        Cache::forever(self::REBUILD_FLAG, true);
    }
}
