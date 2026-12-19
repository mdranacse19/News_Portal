<?php

namespace App\Providers;

use App\Models\Advertisement;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Author;
use App\Models\AuthorTranslation;
use App\Models\Banner;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\GalleryTranslation;
use App\Models\HomepageSection;
use App\Models\MediaFile;
use App\Models\SeoDefault;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\TagTranslation;
use App\Models\User;
use App\Services\PublicApi\PublicCache;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
        SeoDefault::class, Setting::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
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
