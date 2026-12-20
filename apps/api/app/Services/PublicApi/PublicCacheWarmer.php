<?php

namespace App\Services\PublicApi;

use App\Support\Locales;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Throwable;

/**
 * Fills the public API cache with the payloads every reader hits first (site
 * settings, home page, sitemaps) by replaying those requests through the
 * application itself, so the next visitor never pays for a cold cache.
 */
class PublicCacheWarmer
{
    public function __construct(private readonly Kernel $kernel) {}

    /**
     * @return int number of endpoints that answered successfully
     */
    public function warm(): int
    {
        $warmed = 0;

        foreach ($this->targets() as [$path, $query]) {
            $warmed += $this->request($path, $query) ? 1 : 0;
        }

        return $warmed;
    }

    /**
     * @return list<array{0: string, 1: array<string, string>}>
     */
    public function targets(): array
    {
        $targets = [['site', []], ['sitemap', []], ['sitemap/pages', []], ['sitemap/articles', ['page' => '1']], ['sitemap/news', []]];

        foreach (Locales::public() as $locale) {
            $targets[] = ['home', ['locale' => $locale]];
            $targets[] = ['categories', ['locale' => $locale]];
        }

        return $targets;
    }

    /**
     * @param  array<string, string>  $query
     */
    private function request(string $path, array $query): bool
    {
        $original = app('request');
        $request = Request::create('/api/v1/'.$path, 'GET', $query);
        $serverKey = (string) config('news.api_server_key');

        if ($serverKey !== '') {
            $request->headers->set('X-Server-Key', $serverKey);
        }

        try {
            return $this->kernel->handle($request)->isSuccessful();
        } catch (Throwable $e) {
            report($e);

            return false;
        } finally {
            app()->instance('request', $original);
        }
    }
}
