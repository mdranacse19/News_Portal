<?php

namespace Database\Factories;

use App\Models\Gallery;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Gallery>
 */
class GalleryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => Gallery::TYPE_PHOTO,
            'status' => 'draft',
            'is_featured' => false,
            'sort_order' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Gallery $gallery): void {
            $en = 'Gallery '.$gallery->id.' '.fake()->word();
            $gallery->translations()->createMany([
                ['locale' => 'bn', 'title' => "ছবিঘর {$gallery->id}", 'slug' => Slug::make("ছবিঘর {$gallery->id}")],
                ['locale' => 'en', 'title' => $en, 'slug' => Slug::make($en)],
            ]);
        });
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => 'published', 'published_at' => now()->subHour()]);
    }

    public function video(): static
    {
        return $this->state(fn () => ['type' => Gallery::TYPE_VIDEO]);
    }
}
