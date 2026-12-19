<?php

namespace Database\Factories;

use App\Models\Category;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'sort_order' => 0,
            'is_active' => true,
            'show_in_menu' => true,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Category $category): void {
            if ($category->translations()->exists()) {
                return;
            }

            $en = ucfirst(fake()->unique()->word().' '.fake()->word());
            $category->translations()->createMany([
                ['locale' => 'bn', 'name' => "বিভাগ {$category->id}", 'slug' => Slug::make("বিভাগ {$category->id}")],
                ['locale' => 'en', 'name' => $en, 'slug' => Slug::make($en)],
            ]);
        });
    }

    /**
     * @param  array{bn: string, en: string}  $names
     */
    public function named(array $names): static
    {
        return $this->afterCreating(function (Category $category) use ($names): void {
            $category->translations()->delete();

            foreach ($names as $locale => $name) {
                $category->translations()->create(['locale' => $locale, 'name' => $name, 'slug' => Slug::make($name)]);
            }
        });
    }
}
