<?php

namespace App\Services\DemoNews;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

/**
 * Reads public RSS feeds for real-world headlines. Only what publishers put in
 * the feed for syndication is kept (headline, short description, link, date),
 * always with attribution; article bodies are never fetched or copied.
 *
 * @phpstan-type FeedItem array{guid: string, title: string, summary: string, link: string, published_at: CarbonImmutable, source: string, category: string, locale: string}
 */
class DemoFeedReader
{
    /**
     * [url, source name, category key, locale ('' = detect from the headline)]
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string}>
     */
    public const FEEDS = [
        ['https://feeds.bbci.co.uk/bengali/rss.xml', 'BBC News বাংলা', 'bangladesh', 'bn'],
        ['https://feeds.bbci.co.uk/news/world/asia/rss.xml', 'BBC News', 'world', 'en'],
        ['https://feeds.bbci.co.uk/news/business/rss.xml', 'BBC News', 'business', 'en'],
        ['https://feeds.bbci.co.uk/news/technology/rss.xml', 'BBC News', 'technology', 'en'],
        ['https://feeds.bbci.co.uk/news/science_and_environment/rss.xml', 'BBC News', 'environment', 'en'],
        ['https://www.aljazeera.com/xml/rss/all.xml', 'Al Jazeera', 'world', 'en'],
    ];

    /** @var list<string> */
    public array $errors = [];

    /**
     * Newest items first, spread across the feeds.
     *
     * @param  list<array{0: string, 1: string, 2: string, 3: string}>  $feeds
     * @return list<FeedItem>
     */
    public function read(array $feeds, int $limit): array
    {
        $perFeed = [];

        foreach ($feeds as [$url, $source, $category, $locale]) {
            $perFeed[] = $this->items($url, $source, $category, $locale);
        }

        $picked = [];

        for ($round = 0; count($picked) < $limit && $this->anyLeft($perFeed, $round); $round++) {
            foreach ($perFeed as $items) {
                if (isset($items[$round]) && count($picked) < $limit) {
                    $picked[] = $items[$round];
                }
            }
        }

        return $picked;
    }

    /**
     * @param  list<list<FeedItem>>  $perFeed
     */
    private function anyLeft(array $perFeed, int $round): bool
    {
        foreach ($perFeed as $items) {
            if (isset($items[$round])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<FeedItem>
     */
    private function items(string $url, string $source, string $category, string $locale): array
    {
        try {
            $response = Http::timeout(15)->withUserAgent('NewsPortalDemoSeeder/1.0 (+local testing)')->get($url);
        } catch (Throwable $e) {
            $this->errors[] = "{$url}: {$e->getMessage()}";

            return [];
        }

        if (! $response->successful()) {
            $this->errors[] = "{$url}: HTTP {$response->status()}";

            return [];
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($response->body(), SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($xml === false || ! isset($xml->channel->item)) {
            $this->errors[] = "{$url}: not an RSS feed";

            return [];
        }

        $items = [];

        foreach ($xml->channel->item as $item) {
            $title = $this->clean((string) $item->title);
            $link = trim((string) $item->link);

            if ($title === '' || ! Str::startsWith($link, ['http://', 'https://'])) {
                continue;
            }

            try {
                $date = CarbonImmutable::parse((string) $item->pubDate);
            } catch (Throwable) {
                $date = CarbonImmutable::now();
            }

            $items[] = [
                'guid' => substr(sha1($link), 0, 16),
                'title' => Str::limit($title, 230, ''),
                'summary' => Str::limit($this->clean((string) $item->description), 300),
                'link' => $link,
                'published_at' => $date->isFuture() ? CarbonImmutable::now() : $date,
                'source' => $source,
                'category' => $category,
                'locale' => $locale !== '' ? $locale : (preg_match('/\p{Bengali}/u', $title) === 1 ? 'bn' : 'en'),
            ];
        }

        usort($items, fn (array $a, array $b): int => $b['published_at'] <=> $a['published_at']);

        return $items;
    }

    private function clean(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
