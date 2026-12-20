<?php

namespace App\Support;

use App\Models\Page;
use App\Models\PageTranslation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Starter About, Privacy and Terms pages, so footer links never lead to a
 * missing page. The text is a placeholder the site owner is expected to
 * replace; it is not legal advice.
 */
class DefaultPages
{
    /** Phrases only the starter text contains; while present, the page still needs writing. */
    private const PLACEHOLDER_MARKERS = ['Starter text — replace it', 'নমুনা লেখা — পরিবর্তন করুন'];

    public static function isPlaceholder(?string $body): bool
    {
        return $body !== null && Str::contains($body, self::PLACEHOLDER_MARKERS);
    }

    /**
     * Whether any published page still carries starter text.
     */
    public static function placeholdersRemain(): bool
    {
        return PageTranslation::query()
            ->whereHas('page', fn ($query) => $query->where('is_active', true))
            ->where(fn ($query) => collect(self::PLACEHOLDER_MARKERS)->each(fn (string $marker) => $query->orWhere('body', 'like', "%{$marker}%")))
            ->exists();
    }

    /**
     * Creates any starter page that does not exist yet (matched by `key`).
     * Runs from a migration, so model events (activity log, cache purge) stay off.
     */
    public static function install(): void
    {
        Page::withoutEvents(fn () => DB::transaction(function (): void {
            foreach (self::definitions() as $order => [$key, $translations]) {
                if (Page::query()->where('key', $key)->exists()) {
                    continue;
                }

                $page = Page::query()->create(['key' => $key, 'is_active' => true, 'show_in_footer' => true, 'sort_order' => $order]);

                foreach ($translations as $locale => $row) {
                    $page->translations()->create(['locale' => $locale, ...$row]);
                }
            }
        }));
    }

    /**
     * @return list<array{0: string, 1: array<string, array{title: string, slug: string, body: string, seo_description: string}>}>
     */
    private static function definitions(): array
    {
        $note = [
            'en' => '<p><strong>Starter text — replace it.</strong> Edit this page in the admin under Site Pages.</p>',
            'bn' => '<p><strong>নমুনা লেখা — পরিবর্তন করুন।</strong> অ্যাডমিনের Site Pages থেকে এই পাতাটি সম্পাদনা করুন।</p>',
        ];

        return [
            ['about', [
                'en' => [
                    'title' => 'About us',
                    'slug' => 'about',
                    'seo_description' => 'Who we are and how our newsroom works.',
                    'body' => $note['en']
                        .'<p>We are an independent news organisation reporting on Bangladesh and the world in Bangla and English.</p>'
                        .'<h2>Our newsroom</h2><p>Describe your editors, reporters and where you are based.</p>'
                        .'<h2>Corrections</h2><p>If we get something wrong, we correct it and say so. Tell us through the Contact page.</p>',
                ],
                'bn' => [
                    'title' => 'আমাদের সম্পর্কে',
                    'slug' => 'about',
                    'seo_description' => 'আমরা কারা এবং আমাদের বার্তাকক্ষ কীভাবে কাজ করে।',
                    'body' => $note['bn']
                        .'<p>আমরা একটি স্বাধীন সংবাদ প্রতিষ্ঠান, বাংলা ও ইংরেজিতে বাংলাদেশ ও বিশ্বের খবর প্রকাশ করি।</p>'
                        .'<h2>আমাদের বার্তাকক্ষ</h2><p>আপনার সম্পাদক, প্রতিবেদক এবং অফিসের ঠিকানা এখানে লিখুন।</p>'
                        .'<h2>সংশোধনী</h2><p>কোনো ভুল হলে আমরা তা সংশোধন করি এবং জানিয়ে দিই। যোগাযোগ পাতা থেকে আমাদের জানান।</p>',
                ],
            ]],
            ['privacy', [
                'en' => [
                    'title' => 'Privacy policy',
                    'slug' => 'privacy',
                    'seo_description' => 'What information we collect and how we use it.',
                    'body' => $note['en']
                        .'<h2>What we collect</h2><p>When you use the contact form we keep your name, email and message so we can reply.</p>'
                        .'<h2>Cookies</h2><p>We use cookies to remember your choices. With your permission we also use Google Analytics to count visits and Google AdSense to show ads. You can change your choice at any time with the “Cookie settings” link at the bottom of every page.</p>'
                        .'<h2>Your rights</h2><p>Ask us to see or delete the information we hold about you through the Contact page.</p>',
                ],
                'bn' => [
                    'title' => 'গোপনীয়তা নীতি',
                    'slug' => 'privacy',
                    'seo_description' => 'আমরা কী তথ্য সংগ্রহ করি এবং কীভাবে ব্যবহার করি।',
                    'body' => $note['bn']
                        .'<h2>আমরা কী সংগ্রহ করি</h2><p>যোগাযোগ ফর্ম ব্যবহার করলে উত্তর দেওয়ার জন্য আমরা আপনার নাম, ইমেইল ও বার্তা সংরক্ষণ করি।</p>'
                        .'<h2>কুকি</h2><p>আপনার পছন্দ মনে রাখতে আমরা কুকি ব্যবহার করি। আপনার অনুমতি নিয়ে ভিজিট গোনার জন্য Google Analytics এবং বিজ্ঞাপনের জন্য Google AdSense ব্যবহার করি। প্রতিটি পাতার নিচে “কুকি সেটিংস” লিংক থেকে যেকোনো সময় সিদ্ধান্ত বদলাতে পারেন।</p>'
                        .'<h2>আপনার অধিকার</h2><p>আপনার সম্পর্কে আমাদের কাছে থাকা তথ্য দেখতে বা মুছতে যোগাযোগ পাতা থেকে অনুরোধ করুন।</p>',
                ],
            ]],
            ['terms', [
                'en' => [
                    'title' => 'Terms of use',
                    'slug' => 'terms',
                    'seo_description' => 'The rules for using this website and its content.',
                    'body' => $note['en']
                        .'<h2>Using our content</h2><p>You may share links to our stories. Copying whole stories, photos or videos needs our written permission.</p>'
                        .'<h2>Accuracy</h2><p>We work hard to be accurate, but news changes quickly. Check the date on each story.</p>'
                        .'<h2>Links to other sites</h2><p>We are not responsible for the content of websites we link to.</p>',
                ],
                'bn' => [
                    'title' => 'ব্যবহারের শর্তাবলি',
                    'slug' => 'terms',
                    'seo_description' => 'এই ওয়েবসাইট ও এর কনটেন্ট ব্যবহারের নিয়ম।',
                    'body' => $note['bn']
                        .'<h2>আমাদের কনটেন্ট ব্যবহার</h2><p>আমাদের খবরের লিংক শেয়ার করতে পারেন। পুরো খবর, ছবি বা ভিডিও কপি করতে আমাদের লিখিত অনুমতি লাগবে।</p>'
                        .'<h2>নির্ভুলতা</h2><p>আমরা নির্ভুল থাকতে চেষ্টা করি, তবে খবর দ্রুত বদলায়। প্রতিটি খবরের তারিখ দেখে নিন।</p>'
                        .'<h2>অন্য ওয়েবসাইটের লিংক</h2><p>আমরা যেসব ওয়েবসাইটে লিংক দিই সেগুলোর কনটেন্টের জন্য আমরা দায়ী নই।</p>',
                ],
            ]],
        ];
    }
}
