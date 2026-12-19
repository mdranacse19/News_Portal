<?php

namespace Database\Seeders;

use App\Enums\ArticleStatus;
use App\Enums\HomepageSectionType;
use App\Enums\VideoProvider;
use App\Models\Article;
use App\Models\Author;
use App\Models\BreakingNews;
use App\Models\Category;
use App\Models\Gallery;
use App\Models\HomepageSection;
use App\Models\MediaFile;
use App\Models\Tag;
use App\Models\User;
use App\Services\Content\ArticleService;
use App\Services\Media\ImageVariantGenerator;
use App\Services\Media\MediaUploader;
use App\Support\Slug;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Fictional bilingual stories, authors, tags, galleries and a homepage layout so a
 * fresh install looks like a newsroom. Never runs in production, and does nothing
 * when articles already exist.
 *
 *   php artisan db:seed --class=DemoContentSeeder
 */
class DemoContentSeeder extends Seeder
{
    /** @var array<string, array{bn: string, en: string}> */
    private const AUTHORS = [
        'rahim' => ['bn' => 'রহিম উদ্দিন', 'en' => 'Rahim Uddin'],
        'nusrat' => ['bn' => 'নুসরাত জাহান', 'en' => 'Nusrat Jahan'],
        'tanvir' => ['bn' => 'তানভীর আহমেদ', 'en' => 'Tanvir Ahmed'],
    ];

    /** @var array<string, array{bn: string, en: string}> */
    private const TAGS = [
        'budget' => ['bn' => 'বাজেট', 'en' => 'Budget'],
        'climate' => ['bn' => 'জলবায়ু', 'en' => 'Climate'],
        'cricket' => ['bn' => 'ক্রিকেট', 'en' => 'Cricket'],
        'startup' => ['bn' => 'স্টার্টআপ', 'en' => 'Startups'],
        'education' => ['bn' => 'শিক্ষা', 'en' => 'Education'],
        'culture' => ['bn' => 'সংস্কৃতি', 'en' => 'Culture'],
    ];

    /**
     * One paragraph of background per category, so each article body has some substance.
     *
     * @var array<string, array{bn: string, en: string, hue: int}>
     */
    private const BACKGROUND = [
        'News' => [
            'bn' => 'সংশ্লিষ্ট কর্মকর্তারা জানিয়েছেন, বিষয়টি নিয়মিত পর্যবেক্ষণে রাখা হচ্ছে এবং পরবর্তী ধাপের সিদ্ধান্ত আগামী সপ্তাহে জানানো হবে।',
            'en' => 'Officials said the matter is being monitored closely and that the next steps will be announced next week.',
            'hue' => 210,
        ],
        'Bangladesh' => [
            'bn' => 'স্থানীয় বাসিন্দারা বলছেন, এই উদ্যোগ দীর্ঘদিনের প্রত্যাশা পূরণ করবে। তবে বাস্তবায়নের গতি নিয়ে তাঁদের কিছু উদ্বেগও রয়েছে।',
            'en' => 'Local residents say the move answers a long-standing demand, though some are worried about how quickly it will be carried out.',
            'hue' => 150,
        ],
        'World' => [
            'bn' => 'আন্তর্জাতিক বিশ্লেষকদের মতে, এই ঘটনার প্রভাব শুধু সংশ্লিষ্ট অঞ্চলে সীমাবদ্ধ থাকবে না; বৈশ্বিক বাজার ও কূটনীতিতেও তার ছাপ পড়তে পারে।',
            'en' => 'International analysts say the effects will not stay within the region and could reach global markets and diplomacy.',
            'hue' => 270,
        ],
        'Sports' => [
            'bn' => 'ম্যাচ শেষে অধিনায়ক দলের মনোযোগ ও ধারাবাহিকতার প্রশংসা করেছেন। সামনের ম্যাচগুলোতেও একই ছন্দ ধরে রাখাই এখন লক্ষ্য।',
            'en' => 'After the match the captain praised the side for its focus and consistency; the aim now is to keep that rhythm in the games ahead.',
            'hue' => 20,
        ],
        'Business' => [
            'bn' => 'অর্থনীতিবিদরা বলছেন, মূল্যস্ফীতি ও বিনিময় হারের চাপ সামলে বিনিয়োগ আকর্ষণ করাই হবে আগামী প্রান্তিকের বড় চ্যালেঞ্জ।',
            'en' => 'Economists say the main challenge next quarter will be attracting investment while managing inflation and exchange-rate pressure.',
            'hue' => 45,
        ],
        'Entertainment' => [
            'bn' => 'আয়োজকেরা জানিয়েছেন, দর্শকের সাড়া প্রত্যাশার চেয়ে বেশি। আগামী মাসে আরও কয়েকটি প্রদর্শনীর পরিকল্পনা রয়েছে।',
            'en' => 'Organisers said the audience response exceeded expectations, with more screenings planned for next month.',
            'hue' => 320,
        ],
        'Technology' => [
            'bn' => 'প্রযুক্তি বিশেষজ্ঞরা বলছেন, নতুন এই সেবা সাধারণ ব্যবহারকারীর জন্য সহজ হলেও তথ্যের নিরাপত্তা নিয়ে সচেতনতা জরুরি।',
            'en' => 'Technology experts say the new service is easy for ordinary users, but people still need to take care of their data security.',
            'hue' => 190,
        ],
        'Lifestyle' => [
            'bn' => 'চিকিৎসক ও পুষ্টিবিদেরা পরামর্শ দিয়েছেন, ছোট ছোট অভ্যাস বদলেই দীর্ঘমেয়াদি সুফল পাওয়া সম্ভব।',
            'en' => 'Doctors and nutritionists advise that small, steady changes in habit bring the best long-term results.',
            'hue' => 100,
        ],
        'Opinion' => [
            'bn' => 'নীতিনির্ধারকদের উচিত সংশ্লিষ্ট সবার মতামত শোনা। কেবল তাহলেই সিদ্ধান্ত টেকসই ও গ্রহণযোগ্য হবে।',
            'en' => 'Policymakers should listen to everyone concerned; only then will decisions last and be accepted.',
            'hue' => 0,
        ],
    ];

    /**
     * category, author, tags, flags, then bn and en title + summary.
     *
     * @var list<array{0: string, 1: string, 2: list<string>, 3: string, 4: array{0: string, 1: string}, 5: array{0: string, 1: string}}>
     */
    private const STORIES = [
        ['News', 'rahim', ['budget'], 'featured breaking',
            ['রাজধানীতে নতুন গণপরিবহন পরিকল্পনা ঘোষণা', 'শহরের যানজট কমাতে আগামী দুই বছরে ধাপে ধাপে নতুন বাস রুট ও আধুনিক স্টপেজ চালুর পরিকল্পনা ঘোষণা করা হয়েছে।'],
            ['New public transport plan announced for the capital', 'New bus routes and modern stops will be introduced in phases over the next two years to ease congestion.']],
        ['News', 'nusrat', ['education'], '',
            ['স্কুলে ডিজিটাল পাঠ্যবইয়ের পরীক্ষামূলক কার্যক্রম শুরু', 'নির্বাচিত বিদ্যালয়ে এ সপ্তাহ থেকে ডিজিটাল পাঠ্যবই ব্যবহারের পরীক্ষামূলক কার্যক্রম শুরু হয়েছে।'],
            ['Digital textbook pilot begins in schools', 'A pilot using digital textbooks started this week in selected schools.']],
        ['Bangladesh', 'tanvir', ['climate'], 'featured',
            ['উপকূলে বেড়িবাঁধ মেরামতের কাজ শুরু', 'ঘূর্ণিঝড় মৌসুমের আগেই উপকূলীয় জেলাগুলোতে বেড়িবাঁধ মেরামতের কাজ শুরু করেছে পানি উন্নয়ন বোর্ড।'],
            ['Embankment repairs begin along the coast', 'The water development board has started repairing coastal embankments ahead of the cyclone season.']],
        ['Bangladesh', 'rahim', ['culture'], '',
            ['গ্রামীণ মেলায় ফিরছে লোকজ সংস্কৃতি', 'এ বছরের বৈশাখী মেলায় লোকগান, পুতুলনাচ ও হস্তশিল্পের বড় আয়োজন থাকছে।'],
            ['Folk culture returns to village fairs', 'This year\'s New Year fairs will feature folk songs, puppet shows and a large handicraft display.']],
        ['World', 'nusrat', ['climate'], 'featured',
            ['জলবায়ু সম্মেলনে নতুন অর্থায়ন প্রতিশ্রুতি', 'উন্নয়নশীল দেশগুলোর জন্য জলবায়ু অর্থায়ন বাড়ানোর প্রতিশ্রুতি দিয়েছে ধনী দেশগুলোর একটি জোট।'],
            ['New funding pledge at the climate summit', 'A group of wealthy nations has promised to raise climate finance for developing countries.']],
        ['World', 'tanvir', ['budget'], '',
            ['বৈশ্বিক জ্বালানি বাজারে দামের ওঠানামা', 'সরবরাহ নিয়ে অনিশ্চয়তায় এ সপ্তাহে জ্বালানির দামে বড় ধরনের ওঠানামা দেখা গেছে।'],
            ['Energy prices swing in global markets', 'Uncertainty over supply caused sharp swings in energy prices this week.']],
        ['Sports', 'tanvir', ['cricket'], 'featured breaking',
            ['শেষ ওভারের নাটকীয়তায় সিরিজ জয়', 'শেষ ওভারে প্রয়োজন ছিল ৮ রান; দুর্দান্ত ব্যাটিংয়ে ম্যাচ ও সিরিজ নিজেদের করে নিল স্বাগতিকেরা।'],
            ['Series won in a last-over thriller', 'Needing eight from the final over, the hosts held their nerve to take the match and the series.']],
        ['Sports', 'rahim', ['cricket'], '',
            ['তরুণ পেসারদের জন্য নতুন প্রশিক্ষণ কর্মসূচি', 'দেশজুড়ে প্রতিভাবান তরুণ পেসার খুঁজে বের করতে আঞ্চলিক পর্যায়ে নতুন কর্মসূচি চালু হচ্ছে।'],
            ['New training programme for young fast bowlers', 'A regional programme is being launched to find and develop young fast bowling talent.']],
        ['Business', 'nusrat', ['budget'], 'featured',
            ['রপ্তানি আয়ে টানা তৃতীয় মাসে প্রবৃদ্ধি', 'তৈরি পোশাকের পাশাপাশি চামড়া ও কৃষিপণ্যের রপ্তানিতেও ইতিবাচক ধারা দেখা যাচ্ছে।'],
            ['Export earnings grow for a third straight month', 'Leather and farm goods are showing gains alongside garments.']],
        ['Business', 'tanvir', ['startup'], '',
            ['স্টার্টআপে বিনিয়োগ বাড়াতে নতুন তহবিল', 'উদ্যোক্তাদের জন্য সহজ শর্তে মূলধন জোগানোর লক্ষ্যে নতুন একটি তহবিল গঠনের ঘোষণা এসেছে।'],
            ['New fund to boost startup investment', 'A new fund has been announced to give entrepreneurs capital on easier terms.']],
        ['Entertainment', 'nusrat', ['culture'], 'featured',
            ['আন্তর্জাতিক চলচ্চিত্র উৎসবে দেশের ছবির সাফল্য', 'উৎসবে প্রদর্শিত স্বল্পদৈর্ঘ্য চলচ্চিত্রটি দর্শক ও সমালোচক দুই মহলেই প্রশংসা পেয়েছে।'],
            ['Local film shines at an international festival', 'A short film shown at the festival won praise from audiences and critics alike.']],
        ['Entertainment', 'rahim', ['culture'], '',
            ['নতুন নাটকের মঞ্চায়ন ঘিরে দর্শকের ভিড়', 'রাজধানীর মঞ্চে নতুন নাটকের টানা প্রদর্শনীর সব টিকিট কয়েক ঘণ্টার মধ্যে শেষ হয়ে গেছে।'],
            ['Crowds for a new stage production', 'Tickets for the run of a new play in the capital sold out within hours.']],
        ['Technology', 'tanvir', ['startup'], 'featured',
            ['মোবাইল ব্যাংকিংয়ে নতুন নিরাপত্তা ব্যবস্থা', 'প্রতারণা ঠেকাতে মোবাইল আর্থিক সেবায় দুই স্তরের যাচাই ব্যবস্থা চালু হচ্ছে।'],
            ['New security checks for mobile banking', 'Two-step verification is being introduced in mobile financial services to stop fraud.']],
        ['Technology', 'nusrat', ['education'], '',
            ['শিক্ষার্থীদের জন্য বিনামূল্যে কোডিং কর্মশালা', 'জেলা পর্যায়ে স্কুলশিক্ষার্থীদের প্রোগ্রামিং শেখাতে বিনামূল্যে কর্মশালার আয়োজন করা হয়েছে।'],
            ['Free coding workshops for students', 'Free programming workshops have been organised for school students at district level.']],
        ['Lifestyle', 'nusrat', ['education'], '',
            ['ব্যস্ত দিনে সুস্থ থাকার সহজ কিছু অভ্যাস', 'নিয়মিত ঘুম, পর্যাপ্ত পানি ও হালকা ব্যায়াম—এই তিনটি অভ্যাসেই বদলে যেতে পারে প্রতিদিনের শক্তি।'],
            ['Simple habits for staying healthy on busy days', 'Regular sleep, enough water and light exercise can change how much energy you have each day.']],
        ['Lifestyle', 'rahim', ['culture'], '',
            ['ঘরে বসে ঐতিহ্যবাহী পিঠা তৈরির সহজ উপায়', 'শীতের সকালে অল্প উপকরণে বাড়িতেই তৈরি করা যায় ঐতিহ্যবাহী ভাপা পিঠা।'],
            ['An easy way to make traditional pitha at home', 'Traditional steamed pitha can be made at home on a winter morning with just a few ingredients.']],
        ['Opinion', 'tanvir', ['budget'], '',
            ['বাজেট প্রণয়নে স্বচ্ছতা কেন জরুরি', 'জনগণের অর্থ কীভাবে ব্যয় হচ্ছে তা জানার অধিকার নিশ্চিত করতে বাজেট প্রক্রিয়ায় আরও স্বচ্ছতা প্রয়োজন।'],
            ['Why transparency in budgeting matters', 'People have a right to know how public money is spent, and the budget process needs to be more open.']],
        ['Opinion', 'nusrat', ['education'], '',
            ['শিক্ষায় বিনিয়োগই ভবিষ্যতের ভিত্তি', 'মানসম্মত শিক্ষায় বিনিয়োগ ছাড়া টেকসই উন্নয়নের স্বপ্ন অধরাই থেকে যাবে।'],
            ['Investing in education builds the future', 'Without investment in good education, the dream of lasting development will stay out of reach.']],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo content must never be seeded in production.');
        }

        if (Article::query()->exists()) {
            $this->command?->warn('Articles already exist; demo content skipped.');

            return;
        }

        $this->call(CategorySeeder::class);

        $categories = $this->categories();
        $authors = $this->authors();
        $tags = $this->tags();
        $editor = User::query()->where('email', 'editor@newsportal.test')->first();
        $service = app(ArticleService::class);

        $media = [];

        foreach (self::STORIES as $index => [$category, $author, $tagKeys, $flags, $bn, $en]) {
            $background = self::BACKGROUND[$category];
            $image = $this->image($index, $background['hue'], $en[0]);
            $media[] = $image;

            $article = new Article([
                'category_id' => $categories[$category]->id,
                'author_id' => $authors[$author]->id,
                'featured_media_id' => $image->id,
                'created_by' => $editor?->id,
                'updated_by' => $editor?->id,
                'is_featured' => str_contains($flags, 'featured'),
                'is_breaking' => str_contains($flags, 'breaking'),
            ]);

            $service->applyStatus($article, ArticleStatus::PUBLISHED);
            $article->published_at = now()->subHours(($index * 5) + 1);
            $article->save();

            $article->syncTranslations([
                'bn' => $this->translation($bn, $background['bn']),
                'en' => $this->translation($en, $background['en']),
            ], 'title');

            $article->forceFill([
                'reading_time' => $service->readingTime($article->load('translations')),
                'view_count' => random_int(120, 9000) - ($index * 150),
            ])->saveQuietly();

            $article->tags()->sync(array_map(fn (string $key) => $tags[$key]->id, $tagKeys));
        }

        $this->galleries($media, $editor);
        $this->homepage($categories);
        $this->breaking($editor);
    }

    /**
     * @param  array{0: string, 1: string}  $text  title, summary
     * @return array<string, string|null>
     */
    private function translation(array $text, string $background): array
    {
        [$title, $summary] = $text;

        return [
            'title' => $title,
            'slug' => Slug::make($title),
            'summary' => $summary,
            'body' => "<p>{$summary}</p><p>{$background}</p>",
        ];
    }

    /**
     * @return array<string, Category>
     */
    private function categories(): array
    {
        $found = [];

        foreach (array_keys(CategorySeeder::CATEGORIES) as $name) {
            $found[$name] = Category::query()
                ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', Slug::make($name)))
                ->firstOrFail();
        }

        return $found;
    }

    /**
     * @return array<string, Author>
     */
    private function authors(): array
    {
        $found = [];

        foreach (self::AUTHORS as $key => $names) {
            $author = Author::query()->create(['email' => "{$key}@newsportal.test", 'is_active' => true]);
            $author->translations()->createMany([
                ['locale' => 'bn', 'name' => $names['bn'], 'slug' => Slug::make($names['bn']), 'designation' => 'নিজস্ব প্রতিবেদক'],
                ['locale' => 'en', 'name' => $names['en'], 'slug' => Slug::make($names['en']), 'designation' => 'Staff Reporter'],
            ]);
            $found[$key] = $author;
        }

        return $found;
    }

    /**
     * @return array<string, Tag>
     */
    private function tags(): array
    {
        $found = [];

        foreach (self::TAGS as $key => $names) {
            $tag = Tag::query()->create();
            $tag->translations()->createMany([
                ['locale' => 'bn', 'name' => $names['bn'], 'slug' => Slug::make($names['bn'])],
                ['locale' => 'en', 'name' => $names['en'], 'slug' => Slug::make($names['en'])],
            ]);
            $found[$key] = $tag;
        }

        return $found;
    }

    /**
     * @param  list<MediaFile>  $media
     */
    private function galleries(array $media, ?User $editor): void
    {
        $photo = [
            ['ঢাকার একদিন', 'A day in Dhaka', array_slice($media, 0, 6)],
            ['খেলার মাঠের মুহূর্ত', 'Moments from the field', array_slice($media, 6, 6)],
        ];

        foreach ($photo as $position => [$bn, $en, $items]) {
            $gallery = Gallery::query()->create([
                'type' => Gallery::TYPE_PHOTO,
                'status' => 'published',
                'published_at' => now()->subDays($position + 1),
                'is_featured' => $position === 0,
                'cover_media_id' => $items[0]->id,
                'created_by' => $editor?->id,
            ]);

            $gallery->translations()->createMany([
                ['locale' => 'bn', 'title' => $bn, 'slug' => Slug::make($bn)],
                ['locale' => 'en', 'title' => $en, 'slug' => Slug::make($en)],
            ]);

            foreach ($items as $order => $file) {
                $gallery->items()->create([
                    'media_file_id' => $file->id,
                    'caption' => ['bn' => "{$bn} — ছবি ".($order + 1), 'en' => "{$en} — photo ".($order + 1)],
                    'sort_order' => $order,
                ]);
            }
        }

        $video = Gallery::query()->create([
            'type' => Gallery::TYPE_VIDEO,
            'status' => 'published',
            'published_at' => now()->subDays(3),
            'cover_media_id' => $media[2]->id,
            'created_by' => $editor?->id,
        ]);

        $video->translations()->createMany([
            ['locale' => 'bn', 'title' => 'ভিডিও সংগ্রহ', 'slug' => Slug::make('ভিডিও সংগ্রহ')],
            ['locale' => 'en', 'title' => 'Video picks', 'slug' => Slug::make('Video picks')],
        ]);

        $parsed = VideoProvider::parse('https://www.youtube.com/watch?v=aqz-KE-bpKQ');

        $video->items()->create([
            'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'video_provider' => $parsed['provider'] ?? null,
            'video_id' => $parsed['id'] ?? null,
            'caption' => ['bn' => 'নমুনা ভিডিও', 'en' => 'Sample video'],
            'sort_order' => 0,
        ]);
    }

    /**
     * @param  array<string, Category>  $categories
     */
    private function homepage(array $categories): void
    {
        if (HomepageSection::query()->exists()) {
            return;
        }

        $rows = [
            [HomepageSectionType::LATEST, null, ['bn' => 'সর্বশেষ', 'en' => 'Latest'], 6, 'grid'],
            [HomepageSectionType::CATEGORY, 'Bangladesh', null, 4, 'grid'],
            [HomepageSectionType::CATEGORY, 'Sports', null, 4, 'grid'],
            [HomepageSectionType::PHOTO_GALLERY, null, ['bn' => 'ছবিঘর', 'en' => 'Photo galleries'], 4, 'grid'],
            [HomepageSectionType::CATEGORY, 'Technology', null, 4, 'list'],
            [HomepageSectionType::POPULAR, null, ['bn' => 'সবচেয়ে পঠিত', 'en' => 'Most read'], 5, 'list'],
            [HomepageSectionType::VIDEO_GALLERY, null, ['bn' => 'ভিডিও', 'en' => 'Video'], 4, 'grid'],
        ];

        foreach ($rows as $order => [$type, $category, $title, $limit, $layout]) {
            HomepageSection::query()->create([
                'type' => $type,
                'category_id' => $category ? $categories[$category]->id : null,
                'title' => $title,
                'settings' => ['limit' => $limit, 'layout' => $layout],
                'sort_order' => $order + 1,
                'is_active' => true,
            ]);
        }
    }

    private function breaking(?User $editor): void
    {
        if (BreakingNews::query()->exists()) {
            return;
        }

        $breakingArticles = Article::query()
            ->published()
            ->where('is_breaking', true)
            ->with('translations')
            ->orderBy('id')
            ->get();

        foreach ($breakingArticles as $index => $article) {
            $item = BreakingNews::query()->create([
                'article_id' => $article->id,
                'severity' => $index === 0 ? 'urgent' : 'breaking',
                'is_active' => true,
                'sort_order' => $index,
                'starts_at' => now()->subMinutes(15),
                'expires_at' => now()->addDays(7),
                'created_by' => $editor?->id,
                'updated_by' => $editor?->id,
            ]);

            $item->translations()->createMany([
                ['locale' => 'bn', 'headline' => (string) $article->translated('title', 'bn')],
                ['locale' => 'en', 'headline' => (string) $article->translated('title', 'en')],
            ]);
        }
    }

    /**
     * A generated 1600x900 JPEG (colour gradient and a few shapes) so layouts have real images.
     */
    private function image(int $seed, int $hue, string $alt): MediaFile
    {
        $width = 1600;
        $height = 900;
        $canvas = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y++) {
            $light = 0.30 + 0.35 * ($y / $height);
            [$r, $g, $b] = $this->hsl(($hue + $seed * 9) % 360, 0.55, $light);
            imageline($canvas, 0, $y, $width, $y, (int) imagecolorallocate($canvas, $r, $g, $b));
        }

        mt_srand($seed + 1);

        for ($i = 0; $i < 5; $i++) {
            [$r, $g, $b] = $this->hsl(($hue + 40 + $i * 25) % 360, 0.5, 0.7);
            $color = (int) imagecolorallocatealpha($canvas, $r, $g, $b, 95);
            imagefilledellipse($canvas, mt_rand(0, $width), mt_rand(0, $height), mt_rand(200, 700), mt_rand(200, 700), $color);
        }

        $path = (string) tempnam(sys_get_temp_dir(), 'demo');
        imagejpeg($canvas, $path, 86);

        $file = new UploadedFile($path, "demo-{$seed}.jpg", 'image/jpeg', null, true);
        $media = app(MediaUploader::class)->store($file, null, ['alt' => ['bn' => 'নমুনা ছবি', 'en' => $alt]]);

        // Without a worker the queued variant job would never run, so build them now.
        if (config('queue.default') !== 'sync') {
            app(ImageVariantGenerator::class)->generate($media);
        }

        @unlink($path);

        return $media->refresh();
    }

    /**
     * @return array{0: int<0, 255>, 1: int<0, 255>, 2: int<0, 255>}
     */
    private function hsl(int $h, float $s, float $l): array
    {
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;

        [$r, $g, $b] = match (intdiv($h, 60) % 6) {
            0 => [$c, $x, 0],
            1 => [$x, $c, 0],
            2 => [0, $c, $x],
            3 => [0, $x, $c],
            4 => [$x, 0, $c],
            default => [$c, 0, $x],
        };

        $channel = fn (float $value): int => max(0, min(255, (int) round(($value + $m) * 255)));

        return [$channel($r), $channel($g), $channel($b)];
    }
}
