<?php

namespace App\Providers;

use App\Models\Advertisement;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Author;
use App\Models\AuthorTranslation;
use App\Models\Banner;
use App\Models\BreakingNews;
use App\Models\BreakingNewsTranslation;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\GalleryTranslation;
use App\Models\HomepageSection;
use App\Models\InterfaceTranslation;
use App\Models\Language;
use App\Models\MediaFile;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\SeoDefault;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\TagTranslation;
use App\Models\User;
use App\Services\Ai\AiSettings;
use App\Services\PublicApi\PublicCache;
use App\Support\InterfaceCatalog;
use App\Support\LanguageRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Models whose changes show up in public API responses.
     *
     * @var list<class-string<Model>>
     */
    private const PUBLIC_CONTENT_MODELS = [
        Article::class, ArticleTranslation::class,
        Category::class, CategoryTranslation::class,
        Tag::class, TagTranslation::class,
        Author::class, AuthorTranslation::class,
        Gallery::class, GalleryTranslation::class, GalleryItem::class,
        Banner::class, Advertisement::class, HomepageSection::class,
        BreakingNews::class, BreakingNewsTranslation::class,
        Page::class, PageTranslation::class,
        SeoDefault::class, Setting::class, Language::class, InterfaceTranslation::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(LanguageRegistry::class);
        $this->app->scoped(InterfaceCatalog::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureRateLimiting();
        $this->configurePublicCachePurging();

        // `composer dev` runs these next to the server: without the scheduler,
        // scheduled stories never go live and the cache is never warmed.
        DevCommands::artisan('schedule:work', 'scheduler');

        // Horizon swaps the worker for itself, but it only reads Redis queues;
        // on any other connection queued mail would never be sent.
        if (config('queue.default') !== 'redis') {
            DevCommands::except('horizon');
        }
    }

    /**
     * Public API used by the Nuxt site. SSR traffic comes from a few server IPs,
     * so Nuxt identifies itself with X-Server-Key and is not limited per IP.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request): Limit {
            $serverKey = (string) config('news.api_server_key');

            if ($serverKey !== '' && hash_equals($serverKey, (string) $request->header('X-Server-Key'))) {
                return Limit::none();
            }

            return Limit::perMinute((int) config('news.api_rate_limit', 300))->by($request->ip());
        });

        RateLimiter::for('contact', fn (Request $request): array => [
            Limit::perMinute((int) config('news.contact_rate_limit.per_minute', 3))->by('contact-minute:'.$request->ip()),
            Limit::perDay((int) config('news.contact_rate_limit.per_day', 20))->by('contact-day:'.$request->ip()),
        ]);

        RateLimiter::for('ai-assistant', fn (Request $request): Limit => Limit::perMinute(AiSettings::perMinute())
            ->by('ai-assistant:'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
            ->response(fn () => response()->json(['message' => 'Too many AI requests. Wait a minute and try again.'], 429)));
    }

    /**
     * Public API payloads are cached; flush the affected entries when content changes.
     */
    protected function configurePublicCachePurging(): void
    {
        $purge = fn (Model $model) => $this->app->make(PublicCache::class)->purgeFor($model);

        foreach (self::PUBLIC_CONTENT_MODELS as $model) {
            $model::saved($purge);
            $model::deleted($purge);
        }

        // New uploads are not public until used; only metadata edits and deletions matter.
        MediaFile::updated($purge);
        MediaFile::deleted($purge);
    }

    /**
     * Developers implicitly pass every permission check (TileCore pattern).
     */
    protected function configureAuthorization(): void
    {
        Gate::before(fn (mixed $user): ?bool => $user instanceof User && $user->isDeveloper() ? true : null);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // N+1 queries fail loudly in development and tests; production keeps serving.
        Model::preventLazyLoading(! app()->isProduction());

        $slowMs = (int) config('database.slow_query_ms', 0);

        if ($slowMs > 0) {
            DB::whenQueryingForLongerThan($slowMs, function (Connection $connection, QueryExecuted $event) use ($slowMs): void {
                Log::channel(config('database.slow_query_channel'))->warning('Slow query', [
                    'sql' => $event->sql,
                    'time_ms' => round($event->time, 1),
                    'threshold_ms' => $slowMs,
                    'connection' => $event->connectionName,
                ]);
            });
        }

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
