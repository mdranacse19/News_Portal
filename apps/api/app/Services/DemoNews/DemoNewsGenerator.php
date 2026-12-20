<?php

namespace App\Services\DemoNews;

use App\Enums\AdPlacement;
use App\Enums\ArticleStatus;
use App\Enums\HomepageSectionType;
use App\Enums\VideoProvider;
use App\Models\Advertisement;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Author;
use App\Models\Banner;
use App\Models\BreakingNews;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Gallery;
use App\Models\HomepageSection;
use App\Models\MediaFile;
use App\Models\Tag;
use App\Models\User;
use App\Services\Content\ArticleService;
use App\Support\Locales;
use App\Support\Slug;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Builds (and removes) the demo newsroom behind `news:seed-demo`. Everything
 * goes through the normal models and services; nothing that already exists is
 * changed, and every row created is recorded in {@see DemoNewsRegistry}.
 *
 * @phpstan-import-type Story from DemoNewsCatalog
 * @phpstan-import-type FeedItem from DemoFeedReader
 */
class DemoNewsGenerator
{
    public const AUTHOR_EMAIL_DOMAIN = 'demo.newsportal.test';

    public const NAME_PREFIX = '[Demo] ';

    /**
     * Who writes the generated briefs, by category.
     */
    private const BEAT = [
        'news' => 'desk', 'bangladesh' => 'tanjim', 'politics' => 'rafiq', 'world' => 'nasrin',
        'sports' => 'arif', 'cricket' => 'arif', 'football' => 'arif', 'business' => 'tahmina',
        'banking' => 'tahmina', 'technology' => 'imran', 'education' => 'rumana', 'health' => 'sharmin',
        'environment' => 'sabbir', 'entertainment' => 'moumita', 'lifestyle' => 'moumita',
    ];

    /**
     * Banners: [placement, width, height, hue, label].
     *
     * @var array<string, array{0: AdPlacement, 1: int, 2: int, 3: int, 4: string}>
     */
    private const BANNERS = [
        'header' => [AdPlacement::HEADER, 728, 90, 210, 'Winter Book Fair'],
        'home-top' => [AdPlacement::HOME_TOP, 970, 90, 25, 'Visit Bangladesh'],
        'sidebar-top' => [AdPlacement::SIDEBAR_TOP, 300, 250, 150, 'Green Energy Expo'],
        'category-top' => [AdPlacement::CATEGORY_TOP, 728, 90, 280, 'Learn Online'],
    ];

    /**
     * Image ads: [placement, width, height, hue, label, device, priority].
     *
     * @var array<string, array{0: AdPlacement, 1: int, 2: int, 3: int, 4: string, 5: string, 6: int}>
     */
    private const ADS = [
        'home-middle' => [AdPlacement::HOME_MIDDLE, 970, 250, 330, 'Pay with one tap', 'all', 10],
        'article-inline' => [AdPlacement::ARTICLE_INLINE, 300, 250, 190, 'Winter electronics sale', 'all', 5],
        'article-bottom' => [AdPlacement::ARTICLE_BOTTOM, 728, 90, 40, 'Smart homes', 'desktop', 5],
        'footer-mobile' => [AdPlacement::FOOTER, 320, 100, 100, 'Get the app', 'mobile', 1],
    ];

    /**
     * Photo galleries built from story images: [English title, Bengali title, story keys].
     *
     * @var array<string, array{0: string, 1: string, 2: list<string>}>
     */
    private const GALLERIES = [
        'winter-across-bangladesh' => ['Winter across Bangladesh', 'শীতের বাংলাদেশ', [
            'winter-pitha-festivals', 'dhaka-winter-haze', 'sunamganj-flash-floods',
            'lalon-festival-kushtia', 'sundarbans-tiger-survey', 'metro-rail-midnight',
        ]],
        'a-week-of-sport' => ['A week of sport', 'খেলার মাঠের এক সপ্তাহ', [
            'tigers-seal-odi-series', 'dhaka-derby-draw', 'national-school-games',
        ]],
    ];

    /**
     * Creative Commons films (Blender Foundation) for the video gallery.
     */
    private const VIDEOS = [
        ['https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'Big Buck Bunny (Blender Foundation, CC BY)', 'বিগ বাক বানি (ব্লেন্ডার ফাউন্ডেশন, সিসি বিওয়াই)'],
        ['https://www.youtube.com/watch?v=eRsGyueVLvQ', 'Sintel (Blender Foundation, CC BY)', 'সিন্টেল (ব্লেন্ডার ফাউন্ডেশন, সিসি বিওয়াই)'],
    ];

    /**
     * Registry type => label used in the command's summary table.
     */
    private const LABELS = [
        'breaking' => 'breaking news', 'sections' => 'homepage sections', 'messages' => 'reader messages', 'media' => 'media files',
    ];

    private DemoNewsRegistry $registry;

    private ?User $editor = null;

    /** @var Closure(string): void */
    private Closure $log;

    /** @var array<string, Category> */
    private array $categories = [];

    /** @var array<string, Author> */
    private array $authors = [];

    /** @var array<string, Tag> */
    private array $tags = [];

    /** @var array<string, int> story key => featured media id */
    private array $storyMedia = [];

    /** @var array<string, array<string, int>> */
    private array $stats = [];

    public function __construct(
        private readonly ArticleService $articles,
        private readonly DemoImageFactory $images,
        private readonly DemoFeedReader $feeds,
    ) {
        $this->log = function (string $line): void {};
    }

    /**
     * Hand-written stories plus every brief combination.
     */
    public static function maxCount(): int
    {
        return count(DemoNewsCatalog::STORIES) + count(DemoNewsCatalog::BRIEFS) * count(DemoNewsCatalog::DISTRICTS);
    }

    public static function defaultCount(): int
    {
        return count(DemoNewsCatalog::STORIES);
    }

    /**
     * @param  array{count?: int, photos?: bool, fetch?: bool, fetch_limit?: int, feeds?: list<string>}  $options
     * @param  (Closure(string): void)|null  $log
     * @return array<string, array<string, int>>
     */
    public function seed(array $options = [], ?Closure $log = null): array
    {
        $this->log = $log ?? $this->log;
        $this->registry = new DemoNewsRegistry;
        $this->stats = [];
        $this->editor = User::query()->where('email', 'editor@newsportal.test')->first() ?? User::query()->orderBy('id')->first();
        $this->images->photos = (bool) ($options['photos'] ?? false);
        $this->images->uploader = $this->editor;

        $count = max(1, min(self::maxCount(), $options['count'] ?? self::defaultCount()));

        try {
            $this->ensureCategories();
            $this->ensureAuthors();
            $this->ensureTags();

            foreach ($this->stories($count) as $story) {
                $this->ensureStory($story);
            }

            if ($options['fetch'] ?? false) {
                $this->ensureFeedStories($options['fetch_limit'] ?? 10, $options['feeds'] ?? []);
            }

            $this->ensureBreaking();
            $this->ensureGalleries();
            $this->ensureBanners();
            $this->ensureAdvertisements();
            $this->ensureHomepage();
            $this->ensureMessages();
        } finally {
            $this->registry->save();
        }

        return $this->stats;
    }

    /**
     * Delete every registered demo row. Taxonomy, authors and media that other
     * content has started using are kept (and stay registered).
     *
     * @param  (Closure(string): void)|null  $log
     * @return array<string, array<string, int>>
     */
    public function purge(?Closure $log = null): array
    {
        $this->log = $log ?? $this->log;
        $this->registry = new DemoNewsRegistry;
        $this->stats = [];

        try {
            $this->purgeType('breaking', BreakingNews::query());
            $this->purgeType('sections', HomepageSection::query());
            $this->purgeType('banners', Banner::query());
            $this->purgeType('advertisements', Advertisement::query());
            $this->purgeType('galleries', Gallery::withTrashed());
            $this->purgeType('messages', ContactMessage::query());

            foreach ($this->registry->all('articles') as $key => $id) {
                Article::withTrashed()->find($id)?->forceDelete();
                $this->registry->forget('articles', $key);
                $this->count('articles', 'removed');
            }

            $this->purgeType('authors', Author::withTrashed(), fn (Model $author) => Article::withTrashed()->where('author_id', $author->getKey())->exists());
            $this->purgeType('tags', Tag::withTrashed(), fn (Model $tag) => DB::table('article_tag')->where('tag_id', $tag->getKey())->exists());

            foreach (array_reverse($this->registry->all('categories'), true) as $key => $id) {
                $category = Category::withTrashed()->find($id);
                $inUse = $category !== null && (
                    Article::withTrashed()->where('category_id', $id)->exists()
                    || Category::withTrashed()->where('parent_id', $id)->exists()
                    || HomepageSection::query()->where('category_id', $id)->exists()
                );

                if ($inUse) {
                    $this->count('categories', 'kept');

                    continue;
                }

                $category?->forceDelete();
                $this->registry->forget('categories', $key);
                $this->count('categories', 'removed');
            }

            $this->purgeType('media', MediaFile::withTrashed(), fn (Model $media) => $this->mediaInUse((int) $media->getKey()));
        } finally {
            $this->registry->save();
        }

        return $this->stats;
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  (Closure(Model): bool)|null  $inUse
     */
    private function purgeType(string $type, Builder $query, ?Closure $inUse = null): void
    {
        foreach ($this->registry->all($type) as $key => $id) {
            $model = (clone $query)->find($id);

            if ($model !== null && $inUse !== null && $inUse($model)) {
                $this->count(self::LABELS[$type] ?? $type, 'kept');

                continue;
            }

            $model?->forceDelete();

            $this->registry->forget($type, $key);
            $this->count(self::LABELS[$type] ?? $type, 'removed');
        }
    }

    private function mediaInUse(int $id): bool
    {
        return Article::withTrashed()->where(fn ($query) => $query->where('featured_media_id', $id)->orWhere('video_media_id', $id))->exists()
            || DB::table('galleries')->where('cover_media_id', $id)->exists()
            || DB::table('gallery_items')->where('media_file_id', $id)->exists()
            || DB::table('banners')->where('media_file_id', $id)->exists()
            || DB::table('advertisements')->where('media_file_id', $id)->exists()
            || DB::table('authors')->where('photo_media_id', $id)->exists();
    }

    private function ensureCategories(): void
    {
        $order = (int) Category::query()->max('sort_order');

        foreach (DemoNewsCatalog::CATEGORIES as $key => [$en, $bn, $parentKey, $hue]) {
            $existing = $this->findByTranslatedSlug(Category::query(), Slug::make($en), Slug::make($bn));

            if ($existing instanceof Category) {
                $this->categories[$key] = $existing;
                $this->count('categories', 'existing');

                continue;
            }

            $order += 10;
            $category = Category::query()->create([
                'parent_id' => $parentKey !== null ? $this->categories[$parentKey]->id : null,
                'sort_order' => $order,
                'is_active' => true,
                'show_in_menu' => $parentKey === null,
            ]);

            $category->translations()->createMany($this->rows([
                'en' => [
                    'name' => $en,
                    'slug' => Slug::unique($en, 'category_translations', 'en', 'category_id'),
                    'description' => "The latest news, analysis and explainers on {$en}.",
                    'seo_title' => "{$en} news",
                    'seo_description' => "Read the latest {$en} news, analysis and explainers from Bangladesh and around the world.",
                ],
                'bn' => [
                    'name' => $bn,
                    'slug' => Slug::unique($bn, 'category_translations', 'bn', 'category_id'),
                    'description' => "{$bn} নিয়ে সর্বশেষ খবর, বিশ্লেষণ ও ব্যাখ্যা।",
                    'seo_title' => "{$bn} খবর",
                    'seo_description' => "দেশ–বিদেশের {$bn} বিষয়ক সর্বশেষ খবর, বিশ্লেষণ ও ব্যাখ্যা পড়ুন।",
                ],
            ]));

            $this->categories[$key] = $category;
            $this->registry->add('categories', $key, $category->id);
            $this->count('categories', 'created');
        }
    }

    private function ensureAuthors(): void
    {
        $hue = 0;

        foreach (DemoNewsCatalog::AUTHORS as $key => [$en, $bn, $designationEn, $designationBn, $bioEn, $bioBn]) {
            $hue = ($hue + 47) % 360;
            $email = "{$key}@".self::AUTHOR_EMAIL_DOMAIN;
            $author = Author::query()->where('email', $email)->first();

            if ($author !== null) {
                $this->authors[$key] = $author;
                $this->registry->add('authors', $key, $author->id);
                $this->count('authors', 'existing');

                continue;
            }

            [$photo, $created] = $this->images->avatar($key, $hue, ['en' => $en, 'bn' => $bn]);
            $this->rememberMedia($photo, $created);

            $author = Author::query()->create([
                'email' => $email,
                'photo_media_id' => $photo->id,
                'social' => ['website' => "https://example.com/journalists/{$key}"],
                'is_active' => true,
            ]);

            $author->translations()->createMany($this->rows([
                'en' => ['name' => $en, 'slug' => Slug::unique($en, 'author_translations', 'en', 'author_id'), 'designation' => $designationEn, 'bio' => $bioEn],
                'bn' => ['name' => $bn, 'slug' => Slug::unique($bn, 'author_translations', 'bn', 'author_id'), 'designation' => $designationBn, 'bio' => $bioBn],
            ]));

            $this->authors[$key] = $author;
            $this->registry->add('authors', $key, $author->id);
            $this->count('authors', 'created');
        }
    }

    private function ensureTags(): void
    {
        foreach (DemoNewsCatalog::TAGS as $key => [$en, $bn]) {
            $existing = $this->findByTranslatedSlug(Tag::query(), Slug::make($en), Slug::make($bn));

            if ($existing instanceof Tag) {
                $this->tags[$key] = $existing;
                $this->count('tags', 'existing');

                continue;
            }

            $tag = Tag::query()->create();
            $tag->translations()->createMany($this->rows([
                'en' => ['name' => $en, 'slug' => Slug::unique($en, 'tag_translations', 'en', 'tag_id')],
                'bn' => ['name' => $bn, 'slug' => Slug::unique($bn, 'tag_translations', 'bn', 'tag_id')],
            ]));

            $this->tags[$key] = $tag;
            $this->registry->add('tags', $key, $tag->id);
            $this->count('tags', 'created');
        }
    }

    /**
     * The first $count stories: hand-written ones, then generated district briefs.
     *
     * @return list<Story>
     */
    private function stories(int $count): array
    {
        $stories = array_slice(DemoNewsCatalog::STORIES, 0, $count);

        for ($index = 0; count($stories) < $count; $index++) {
            $stories[] = $this->brief($index);
        }

        return $stories;
    }

    /**
     * @return Story
     */
    private function brief(int $index): array
    {
        $template = DemoNewsCatalog::BRIEFS[$index % count(DemoNewsCatalog::BRIEFS)];
        [$districtEn, $districtBn, $genitive, $locative] = DemoNewsCatalog::DISTRICTS[intdiv($index, count(DemoNewsCatalog::BRIEFS)) % count(DemoNewsCatalog::DISTRICTS)];
        $key = 'brief-'.($index + 1);
        $a = $this->between("{$key}-a", $template['a']);
        $b = $this->between("{$key}-b", $template['b']);

        $fill = fn (string $text, string $locale): string => strtr($text, [
            '{d}' => $districtEn,
            '{db}' => $districtBn,
            '{dg}' => $genitive,
            '{dl}' => $locative,
            '{a}' => $this->number($a, $locale),
            '{b}' => $this->number($b, $locale),
        ]);

        $text = function (string $locale) use ($template, $fill): array {
            $lines = $locale === 'bn' ? $template['bn'] : $template['en'];
            [$name, $nameBn] = DemoNewsCatalog::CATEGORIES[$template['category']];

            return [
                'kicker' => $locale === 'bn' ? $nameBn : $name,
                'title' => $fill($lines[0], $locale),
                'summary' => $fill($lines[1], $locale),
                'body' => [$fill($lines[2], $locale), $fill($lines[3], $locale)],
                'caption' => $locale === 'bn' ? 'ফাইল ছবি' : 'File photo',
            ];
        };

        return [
            'key' => $key,
            'category' => $template['category'],
            'author' => $index % 2 === 0 ? self::BEAT[$template['category']] : 'desk',
            'tags' => $template['tags'],
            'status' => 'published',
            'hours' => 72 + $index * 5,
            'views' => 100 + crc32($key) % 2400,
            'en' => $text('en'),
            'bn' => $text('bn'),
        ];
    }

    /**
     * @param  Story  $story
     */
    private function ensureStory(array $story): void
    {
        $key = $story['key'];
        $registered = $this->registry->id('articles', $key);

        if ($registered !== null && Article::withTrashed()->whereKey($registered)->exists()) {
            $this->rememberStoryMedia($key, $registered);
            $this->count('articles', 'existing');

            return;
        }

        $this->registry->forget('articles', $key);

        if ($this->slugTaken('en', $story['en']['title']) || $this->slugTaken('bn', $story['bn']['title'])) {
            ($this->log)("Skipped \"{$story['en']['title']}\": an article with the same slug already exists.");
            $this->count('articles', 'skipped');

            return;
        }

        [$media, $created] = $this->images->story(
            $key,
            DemoNewsCatalog::CATEGORIES[$story['category']][3],
            ['en' => $story['en']['caption'], 'bn' => $story['bn']['caption']],
            ['en' => $story['en']['caption'], 'bn' => $story['bn']['caption']],
        );
        $this->rememberMedia($media, $created);

        $article = new Article([
            'category_id' => $this->categories[$story['category']]->id,
            'author_id' => $this->authors[$story['author']]->id,
            'created_by' => $this->editor?->id,
            'updated_by' => $this->editor?->id,
            'is_featured' => $story['featured'] ?? false,
            'is_breaking' => $story['breaking'] ?? false,
            'featured_media_id' => $media->id,
        ]);

        if (isset($story['video']) && ($video = VideoProvider::parse($story['video'])) !== null) {
            $article->fill(['video_url' => $story['video'], 'video_provider' => $video['provider'], 'video_id' => $video['id']]);
        }

        $this->applyStatus($article, ArticleStatus::from($story['status']), $story['hours'], $key);
        $article->save();

        $article->syncTranslations($this->locales([
            'en' => $this->translation($article, 'en', $story['en']),
            'bn' => $this->translation($article, 'bn', $story['bn']),
        ]), 'title');

        $this->finishArticle($article, $story['views'], array_map(fn (string $tag) => $this->tags[$tag]->id, $story['tags']));

        if ($article->status === ArticleStatus::PUBLISHED && ($story['featured'] ?? false)) {
            $this->articles->snapshot($article, $this->editor);
        }

        $this->registry->add('articles', $key, $article->id);
        $this->storyMedia[$key] = $media->id;
        $this->count('articles', 'created');
    }

    /**
     * @param  list<string>  $customFeeds
     */
    private function ensureFeedStories(int $limit, array $customFeeds): void
    {
        $feeds = $customFeeds === []
            ? DemoFeedReader::FEEDS
            : array_map(fn (string $url): array => [$url, (string) (parse_url($url, PHP_URL_HOST) ?: $url), 'news', ''], $customFeeds);

        $items = $this->feeds->read($feeds, max(1, $limit));

        foreach ($this->feeds->errors as $error) {
            ($this->log)("Feed skipped: {$error}");
        }

        foreach ($items as $item) {
            $this->ensureFeedStory($item);
        }
    }

    /**
     * A one-language entry that shows only the publisher's own headline and
     * summary, with a link back to the full report.
     *
     * @param  FeedItem  $item
     */
    private function ensureFeedStory(array $item): void
    {
        $key = "feed-{$item['guid']}";
        $locale = $item['locale'];
        $registered = $this->registry->id('articles', $key);

        if ($registered !== null && Article::withTrashed()->whereKey($registered)->exists()) {
            $this->count('feed articles', 'existing');

            return;
        }

        if (! Locales::isValid($locale) || $this->slugTaken($locale, $item['title'])) {
            $this->count('feed articles', 'skipped');

            return;
        }

        $caption = $locale === 'bn' ? 'প্রতীকী ছবি' : 'Illustration, not a photo from the original report';
        [$media, $created] = $this->images->story($key, DemoNewsCatalog::CATEGORIES[$item['category']][3] ?? 200, [$locale => $caption], [$locale => $caption]);
        $this->rememberMedia($media, $created);

        $article = new Article([
            'category_id' => ($this->categories[$item['category']] ?? $this->categories['news'])->id,
            'author_id' => $this->authors['desk']->id,
            'created_by' => $this->editor?->id,
            'updated_by' => $this->editor?->id,
            'featured_media_id' => $media->id,
        ]);
        $article->published_at = $item['published_at'];
        $this->articles->applyStatus($article, ArticleStatus::PUBLISHED);
        $article->save();

        $source = e($item['source']);
        $link = e($item['link']);
        $summary = $item['summary'] !== '' ? $item['summary'] : $item['title'];
        $note = $locale === 'bn'
            ? "<p><em>এই নমুনা খবরটি {$source}-এর পাবলিক আরএসএস ফিড থেকে নেওয়া। এখানে শুধু শিরোনাম ও প্রকাশকের দেওয়া সংক্ষিপ্ত বিবরণ দেখানো হয়েছে।</em></p><p><a href=\"{$link}\" target=\"_blank\" rel=\"noopener nofollow\">{$source}-এ পুরো খবর পড়ুন</a></p>"
            : "<p><em>This demo entry comes from the public RSS feed of {$source}. Only the headline and the publisher's own short summary are shown here.</em></p><p><a href=\"{$link}\" target=\"_blank\" rel=\"noopener nofollow\">Read the full story on {$source}</a></p>";

        $article->syncTranslations([$locale => [
            'title' => $item['title'],
            'slug' => Slug::unique($item['title'], 'article_translations', $locale, 'article_id', $article->id),
            'kicker' => Str::limit($item['source'], 110, ''),
            'summary' => $summary,
            'body' => '<p>'.e($summary).'</p>'.$note,
            'seo_title' => Str::limit($item['title'], 70, ''),
            'seo_description' => Str::limit($summary, 155),
        ]], 'title');

        $this->finishArticle($article, 50 + crc32($key) % 1500, []);
        $this->registry->add('articles', $key, $article->id);
        $this->count('feed articles', 'created');
    }

    /**
     * @param  list<int>  $tagIds
     */
    private function finishArticle(Article $article, int $views, array $tagIds): void
    {
        $article->load('translations');
        $created = ($article->published_at ?? now())->copy()->subMinutes(45);

        $article->forceFill([
            'reading_time' => $this->articles->readingTime($article),
            'view_count' => $views,
            'created_at' => $created->isFuture() ? now() : $created,
        ])->saveQuietly();

        $article->tags()->sync($tagIds);
    }

    private function applyStatus(Article $article, ArticleStatus $status, int $hours, string $key): void
    {
        $jitter = crc32($key) % 45;

        if ($status === ArticleStatus::PUBLISHED || $status === ArticleStatus::ARCHIVED) {
            $article->published_at = now()->subHours($hours)->subMinutes($jitter);
        }

        $this->articles->applyStatus(
            $article,
            $status,
            $status === ArticleStatus::SCHEDULED ? now()->addHours($hours)->addMinutes($jitter) : null,
        );
    }

    /**
     * @param  array{kicker: string, title: string, summary: string, body: list<string>, caption: string}  $text
     * @return array<string, string>
     */
    private function translation(Article $article, string $locale, array $text): array
    {
        return [
            'title' => $text['title'],
            'slug' => Slug::unique($text['title'], 'article_translations', $locale, 'article_id', $article->id),
            'kicker' => $text['kicker'],
            'summary' => $text['summary'],
            'body' => $this->html($text['body']),
            'seo_title' => Str::limit($text['title'], 70, ''),
            'seo_description' => Str::limit($text['summary'], 155),
        ];
    }

    /**
     * @param  list<string>  $lines
     */
    private function html(array $lines): string
    {
        return implode('', array_map(function (string $line): string {
            return match (true) {
                str_starts_with($line, '## ') => '<h2>'.e(substr($line, 3)).'</h2>',
                str_starts_with($line, '> ') => '<blockquote><p>'.e(substr($line, 2)).'</p></blockquote>',
                str_starts_with($line, '- ') => '<ul>'.implode('', array_map(fn (string $item) => '<li>'.e(trim($item)).'</li>', explode('|', substr($line, 2)))).'</ul>',
                default => '<p>'.e($line).'</p>',
            };
        }, $lines));
    }

    private function ensureBreaking(): void
    {
        $order = 0;

        foreach (DemoNewsCatalog::STORIES as $story) {
            if (! ($story['breaking'] ?? false)) {
                continue;
            }

            $article = Article::query()->find($this->registry->id('articles', $story['key']) ?? 0);

            if ($article === null || $article->status !== ArticleStatus::PUBLISHED) {
                continue;
            }

            if (BreakingNews::query()->where('article_id', $article->id)->exists()) {
                $this->count('breaking news', 'existing');

                continue;
            }

            $item = BreakingNews::query()->create([
                'article_id' => $article->id,
                'severity' => $order === 0 ? 'urgent' : 'breaking',
                'is_active' => true,
                'sort_order' => $order++,
                'starts_at' => now()->subMinutes(20),
                'expires_at' => now()->addDays(3),
                'created_by' => $this->editor?->id,
                'updated_by' => $this->editor?->id,
            ]);
            $item->translations()->createMany($this->rows([
                'en' => ['headline' => $story['en']['title']],
                'bn' => ['headline' => $story['bn']['title']],
            ]));

            $this->registry->add('breaking', $story['key'], $item->id);
            $this->count('breaking news', 'created');
        }

        foreach (DemoNewsCatalog::TICKER as $key => [$severity, $hours, $en, $bn]) {
            $registered = $this->registry->id('breaking', "ticker-{$key}");

            if ($registered !== null && BreakingNews::query()->whereKey($registered)->exists()) {
                $this->count('breaking news', 'existing');

                continue;
            }

            $item = BreakingNews::query()->create([
                'severity' => $severity,
                'is_active' => true,
                'sort_order' => $order++,
                'starts_at' => now()->subMinutes(10),
                'expires_at' => now()->addHours($hours),
                'created_by' => $this->editor?->id,
                'updated_by' => $this->editor?->id,
            ]);
            $item->translations()->createMany($this->rows(['en' => ['headline' => $en], 'bn' => ['headline' => $bn]]));

            $this->registry->add('breaking', "ticker-{$key}", $item->id);
            $this->count('breaking news', 'created');
        }
    }

    private function ensureGalleries(): void
    {
        $position = 0;

        foreach (self::GALLERIES as $key => [$en, $bn, $storyKeys]) {
            $position++;

            if ($this->registeredExists('galleries', $key, Gallery::query())) {
                $this->count('galleries', 'existing');

                continue;
            }

            $mediaIds = array_values(array_filter(array_map(fn (string $story) => $this->storyMedia[$story] ?? null, $storyKeys)));

            if (count($mediaIds) < 2) {
                continue;
            }

            $gallery = $this->gallery(Gallery::TYPE_PHOTO, $en, $bn, $mediaIds[0], $position);

            foreach ($mediaIds as $order => $mediaId) {
                $caption = MediaFile::query()->find($mediaId)?->caption;
                $gallery->items()->create([
                    'media_file_id' => $mediaId,
                    'caption' => is_array($caption) ? $caption : null,
                    'sort_order' => $order,
                ]);
            }

            $this->registry->add('galleries', $key, $gallery->id);
            $this->count('galleries', 'created');
        }

        if ($this->registeredExists('galleries', 'videos-of-the-week', Gallery::query())) {
            $this->count('galleries', 'existing');

            return;
        }

        $cover = $this->storyMedia['dhaka-film-festival'] ?? (array_values($this->storyMedia)[0] ?? null);
        $gallery = $this->gallery(Gallery::TYPE_VIDEO, 'Videos of the week', 'সপ্তাহের ভিডিও', $cover, ++$position);

        foreach (self::VIDEOS as $order => [$url, $en, $bn]) {
            $video = VideoProvider::parse($url);
            $gallery->items()->create([
                'video_url' => $url,
                'video_provider' => $video['provider'] ?? null,
                'video_id' => $video['id'] ?? null,
                'caption' => ['en' => $en, 'bn' => $bn],
                'sort_order' => $order,
            ]);
        }

        $this->registry->add('galleries', 'videos-of-the-week', $gallery->id);
        $this->count('galleries', 'created');
    }

    private function gallery(string $type, string $en, string $bn, ?int $coverId, int $position): Gallery
    {
        $gallery = Gallery::query()->create([
            'type' => $type,
            'cover_media_id' => $coverId,
            'status' => 'published',
            'published_at' => now()->subDays($position),
            'is_featured' => $position === 1,
            'sort_order' => $position,
            'created_by' => $this->editor?->id,
        ]);

        $gallery->translations()->createMany($this->rows([
            'en' => ['title' => $en, 'slug' => Slug::unique($en, 'gallery_translations', 'en', 'gallery_id'), 'description' => "{$en}: a selection from our photographers and partners."],
            'bn' => ['title' => $bn, 'slug' => Slug::unique($bn, 'gallery_translations', 'bn', 'gallery_id'), 'description' => "{$bn}: আমাদের আলোকচিত্রী ও সহযোগীদের বাছাই করা সংগ্রহ।"],
        ]));

        return $gallery;
    }

    private function ensureBanners(): void
    {
        $order = 0;

        foreach (self::BANNERS as $key => [$placement, $width, $height, $hue, $label]) {
            $order++;

            if ($this->registeredExists('banners', $key, Banner::query())) {
                $this->count('banners', 'existing');

                continue;
            }

            [$media, $created] = $this->images->banner("banner-{$key}", $width, $height, $hue, $label);
            $this->rememberMedia($media, $created);

            $banner = Banner::query()->create([
                'placement' => $placement,
                'title' => self::NAME_PREFIX.$label,
                'media_file_id' => $media->id,
                'link_url' => "https://example.com/demo-banners/{$key}",
                'open_in_new_tab' => true,
                'locale' => null,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addDays(30),
                'is_active' => true,
                'sort_order' => $order,
            ]);

            $this->registry->add('banners', $key, $banner->id);
            $this->count('banners', 'created');
        }
    }

    private function ensureAdvertisements(): void
    {
        foreach (self::ADS as $key => [$placement, $width, $height, $hue, $label, $device, $priority]) {
            if ($this->registeredExists('advertisements', $key, Advertisement::query())) {
                $this->count('advertisements', 'existing');

                continue;
            }

            [$media, $created] = $this->images->banner("ad-{$key}", $width, $height, $hue, $label);
            $this->rememberMedia($media, $created);

            $ad = Advertisement::query()->create([
                'name' => self::NAME_PREFIX.$label,
                'placement' => $placement,
                'type' => 'image',
                'media_file_id' => $media->id,
                'link_url' => "https://example.com/demo-ads/{$key}",
                'locale' => null,
                'device' => $device,
                'starts_at' => now()->subDays(2),
                'ends_at' => now()->addDays(30),
                'is_active' => true,
                'priority' => $priority,
            ]);
            $this->fakeDelivery($ad, $key);

            $this->registry->add('advertisements', $key, $ad->id);
            $this->count('advertisements', 'created');
        }

        if ($this->registeredExists('advertisements', 'house-newsletter', Advertisement::query())) {
            $this->count('advertisements', 'existing');

            return;
        }

        $ad = Advertisement::query()->create([
            'name' => self::NAME_PREFIX.'Newsletter house ad',
            'placement' => AdPlacement::SIDEBAR_BOTTOM,
            'type' => 'html',
            'html_code' => '<div style="padding:16px;border:1px dashed #94a3b8;border-radius:8px;text-align:center;font-family:sans-serif">'
                .'<strong>Get the morning briefing</strong><br><span>Demo house ad &middot; সকালের সংবাদ সরাসরি ইনবক্সে</span></div>',
            'locale' => null,
            'device' => 'all',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->addDays(30),
            'is_active' => true,
            'priority' => 1,
        ]);
        $this->fakeDelivery($ad, 'house-newsletter');

        $this->registry->add('advertisements', 'house-newsletter', $ad->id);
        $this->count('advertisements', 'created');
    }

    /**
     * Plausible delivery numbers so the ads dashboard has something to show.
     */
    private function fakeDelivery(Advertisement $ad, string $key): void
    {
        $impressions = 1_500 + crc32($key) % 18_000;
        $ad->forceFill(['impressions' => $impressions, 'clicks' => intdiv($impressions, 60 + crc32($key) % 90)])->saveQuietly();
    }

    /**
     * A full layout on an empty homepage; otherwise only the demo-relevant block
     * types that are missing are appended, leaving the curated layout alone.
     */
    private function ensureHomepage(): void
    {
        $rows = [
            'latest' => [HomepageSectionType::LATEST, null, ['bn' => 'সর্বশেষ', 'en' => 'Latest'], 6, 'grid'],
            'featured' => [HomepageSectionType::FEATURED, null, ['bn' => 'নির্বাচিত', 'en' => 'Featured'], 4, 'grid'],
            'bangladesh' => [HomepageSectionType::CATEGORY, 'bangladesh', null, 4, 'grid'],
            'politics' => [HomepageSectionType::CATEGORY, 'politics', null, 4, 'list'],
            'world' => [HomepageSectionType::CATEGORY, 'world', null, 4, 'grid'],
            'sports' => [HomepageSectionType::CATEGORY, 'sports', null, 4, 'grid'],
            'photos' => [HomepageSectionType::PHOTO_GALLERY, null, ['bn' => 'ছবিঘর', 'en' => 'Photo galleries'], 4, 'grid'],
            'business' => [HomepageSectionType::CATEGORY, 'business', null, 4, 'list'],
            'technology' => [HomepageSectionType::CATEGORY, 'technology', null, 4, 'grid'],
            'popular' => [HomepageSectionType::POPULAR, null, ['bn' => 'সবচেয়ে পঠিত', 'en' => 'Most read'], 5, 'list'],
            'environment' => [HomepageSectionType::CATEGORY, 'environment', null, 4, 'grid'],
            'video' => [HomepageSectionType::VIDEO, null, ['bn' => 'ভিডিও খবর', 'en' => 'Video stories'], 4, 'grid'],
            'videos' => [HomepageSectionType::VIDEO_GALLERY, null, ['bn' => 'ভিডিও', 'en' => 'Videos'], 4, 'grid'],
            'lifestyle' => [HomepageSectionType::CATEGORY, 'lifestyle', null, 4, 'grid'],
        ];

        $registered = array_filter($this->registry->all('sections'), fn (int $id) => HomepageSection::query()->whereKey($id)->exists());

        if ($registered !== []) {
            foreach ($registered as $id) {
                $this->count('homepage sections', 'existing');
            }

            return;
        }

        if (HomepageSection::query()->exists()) {
            $present = HomepageSection::query()->pluck('type')->map(fn (mixed $type) => $type instanceof HomepageSectionType ? $type->value : (string) $type)->all();
            $rows = array_filter($rows, fn (array $row) => in_array($row[0], [HomepageSectionType::FEATURED, HomepageSectionType::VIDEO], true) && ! in_array($row[0]->value, $present, true));
        }

        $order = (int) HomepageSection::query()->max('sort_order');

        foreach ($rows as $key => [$type, $category, $title, $limit, $layout]) {
            $section = HomepageSection::query()->create([
                'type' => $type,
                'category_id' => $category !== null ? $this->categories[$category]->id : null,
                'title' => $title,
                'settings' => ['limit' => $limit, 'layout' => $layout],
                'sort_order' => ++$order,
                'is_active' => true,
            ]);

            $this->registry->add('sections', $key, $section->id);
            $this->count('homepage sections', 'created');
        }
    }

    private function ensureMessages(): void
    {
        $hours = 0;

        foreach (DemoNewsCatalog::MESSAGES as $key => [$name, $email, $subject, $message, $locale, $status]) {
            $hours += 7;

            if ($this->registeredExists('messages', $key, ContactMessage::query())) {
                $this->count('reader messages', 'existing');

                continue;
            }

            $sent = now()->subHours($hours);
            $contact = ContactMessage::query()->create([
                'name' => $name,
                'email' => $email,
                'subject' => $subject,
                'message' => $message,
                'locale' => Locales::isValid($locale) ? $locale : Locales::default(),
                'status' => $status,
                'ip' => '127.0.0.1',
                'user_agent' => 'news:seed-demo',
                'read_at' => $status === 'new' ? null : $sent->copy()->addHours(2),
                'handled_by' => $status === 'replied' ? $this->editor?->id : null,
            ]);
            $contact->forceFill(['created_at' => $sent, 'updated_at' => $sent])->saveQuietly();

            $this->registry->add('messages', $key, $contact->id);
            $this->count('reader messages', 'created');
        }
    }

    /**
     * @param  Builder<covariant Model>  $query
     */
    private function registeredExists(string $type, string $key, Builder $query): bool
    {
        $id = $this->registry->id($type, $key);

        if ($id !== null && $query->whereKey($id)->exists()) {
            return true;
        }

        $this->registry->forget($type, $key);

        return false;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return TModel|null
     */
    private function findByTranslatedSlug(Builder $query, string $en, string $bn): ?Model
    {
        return $query->whereHas('translations', fn ($inner) => $inner
            ->where(fn ($q) => $q->where('locale', 'en')->where('slug', $en))
            ->orWhere(fn ($q) => $q->where('locale', 'bn')->where('slug', $bn)))
            ->first();
    }

    private function slugTaken(string $locale, string $title): bool
    {
        return ArticleTranslation::query()->where('locale', $locale)->where('slug', Slug::make($title))->exists();
    }

    private function rememberStoryMedia(string $key, int $articleId): void
    {
        $mediaId = Article::withTrashed()->whereKey($articleId)->value('featured_media_id');

        if ($mediaId !== null) {
            $this->storyMedia[$key] = (int) $mediaId;
        }
    }

    private function rememberMedia(MediaFile $media, bool $created): void
    {
        if ($created) {
            $this->registry->add('media', (string) $media->id, $media->id);
            $this->count('media files', 'created');
        } else {
            $this->count('media files', 'existing');
        }
    }

    /**
     * Keep only languages this site has configured.
     *
     * @template T
     *
     * @param  array<string, T>  $byLocale
     * @return array<string, T>
     */
    private function locales(array $byLocale): array
    {
        return array_filter($byLocale, fn (string $locale) => Locales::isValid($locale), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Translation rows for `createMany`, one per configured language.
     *
     * @param  array<string, array<string, string>>  $byLocale
     * @return list<array<string, string>>
     */
    private function rows(array $byLocale): array
    {
        $rows = [];

        foreach ($this->locales($byLocale) as $locale => $fields) {
            $rows[] = ['locale' => $locale, ...$fields];
        }

        return $rows;
    }

    /**
     * @param  array{0: int, 1: int}  $range
     */
    private function between(string $seed, array $range): int
    {
        [$min, $max] = $range;

        return $max <= $min ? $min : $min + crc32($seed) % ($max - $min + 1);
    }

    private function number(int $value, string $locale): string
    {
        $formatted = number_format($value);

        return $locale === 'bn' ? strtr($formatted, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']) : $formatted;
    }

    private function count(string $type, string $outcome): void
    {
        $this->stats[$type][$outcome] = ($this->stats[$type][$outcome] ?? 0) + 1;
    }
}
