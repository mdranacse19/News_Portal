<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Support\Slug;
use Illuminate\Database\Seeder;

/**
 * The top-level site structure (IA). Safe for every environment and safe to re-run:
 * a category is matched by its English slug, so editors' later renames are kept.
 */
class CategorySeeder extends Seeder
{
    /**
     * English name => Bengali name, in menu order.
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'News' => 'সংবাদ',
        'Bangladesh' => 'বাংলাদেশ',
        'World' => 'বিশ্ব',
        'Sports' => 'খেলা',
        'Business' => 'অর্থনীতি',
        'Entertainment' => 'বিনোদন',
        'Technology' => 'প্রযুক্তি',
        'Lifestyle' => 'জীবনযাপন',
        'Opinion' => 'মতামত',
    ];

    public function run(): void
    {
        $order = 0;

        foreach (self::CATEGORIES as $en => $bn) {
            $order += 10;
            $slug = Slug::make($en);

            $exists = Category::query()
                ->whereHas('translations', fn ($query) => $query->where('locale', 'en')->where('slug', $slug))
                ->exists();

            if ($exists) {
                continue;
            }

            $category = Category::query()->create([
                'parent_id' => null,
                'sort_order' => $order,
                'is_active' => true,
                'show_in_menu' => true,
            ]);

            $category->translations()->createMany([
                ['locale' => 'bn', 'name' => $bn, 'slug' => Slug::make($bn)],
                ['locale' => 'en', 'name' => $en, 'slug' => $slug],
            ]);
        }
    }
}
