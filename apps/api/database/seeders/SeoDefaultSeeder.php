<?php

namespace Database\Seeders;

use App\Models\SeoDefault;
use Illuminate\Database\Seeder;

/**
 * Starting SEO defaults so pages without their own text still get a title and a
 * meta description. Existing rows are left alone; editors own them from then on
 * (Settings → SEO).
 */
class SeoDefaultSeeder extends Seeder
{
    public function run(): void
    {
        $name = (string) config('app.name');

        $defaults = [
            'bn' => 'বাংলাদেশ ও বিশ্বের সর্বশেষ সংবাদ, বিশ্লেষণ, খেলা, অর্থনীতি, প্রযুক্তি ও বিনোদনের খবর পড়ুন।',
            'en' => 'Read the latest news, analysis, sport, business, technology and entertainment from Bangladesh and around the world.',
        ];

        foreach ($defaults as $locale => $description) {
            SeoDefault::query()->firstOrCreate(['locale' => $locale], [
                'site_name' => $name,
                'title_separator' => '|',
                'default_title' => $name,
                'default_description' => $description,
            ]);
        }
    }
}
