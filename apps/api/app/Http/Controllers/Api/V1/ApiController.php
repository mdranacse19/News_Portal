<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PublicApi\PublicCache;
use App\Services\PublicApi\SeoBuilder;
use App\Support\Locales;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Every public response is `{ data, meta: { locale, … } }`; lists add `meta.pagination`,
 * pages add `meta.seo`.
 */
abstract class ApiController extends Controller
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public function __construct(
        protected readonly PublicCache $cache,
        protected readonly SeoBuilder $seo,
    ) {}

    protected function locale(Request $request): string
    {
        return Locales::resolvePublic($request->string('locale')->value());
    }

    /**
     * @param  list<string>  $tags
     * @param  array<array-key, mixed>  $parts  everything the payload depends on
     * @param  Closure(): array<string, mixed>  $build
     */
    protected function cached(array $tags, string $name, array $parts, Closure $build): JsonResponse
    {
        $payload = $this->cache->remember($tags, $name.':'.md5((string) json_encode($parts)), $build);

        return $this->json($payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function json(array $payload, int $status = 200): JsonResponse
    {
        return response()->json($payload, $status, [], self::JSON_FLAGS);
    }

    /**
     * `page` and `per_page` from the query string, validated.
     *
     * @return array{page: int, per_page: int}
     */
    protected function paging(Request $request): array
    {
        $request->validate([
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.config('news.max_per_page')],
        ]);

        return [
            'page' => max(1, $request->integer('page', 1)),
            'per_page' => $request->integer('per_page', (int) config('news.per_page')),
        ];
    }

    /**
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array{current_page: int, last_page: int, per_page: int, total: int}
     */
    protected function pagination(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }

    /**
     * Page 2+ of a listing points canonical at itself and stays out of the index.
     *
     * @return array{query?: array<string, int>, robots?: string}
     */
    protected function pageSeo(int $page): array
    {
        return $page > 1 ? ['query' => ['page' => $page], 'robots' => SeoBuilder::ROBOTS_NOINDEX] : [];
    }
}
