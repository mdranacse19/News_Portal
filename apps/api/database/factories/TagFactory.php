<?php

namespace Database\Factories;

use App\Models\Tag;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Tag $tag): void {
            $en = fake()->unique()->word().'-'.$tag->id;
            $tag->translations()->createMany([
                ['locale' => 'bn', 'name' => "ট্যাগ {$tag->id}", 'slug' => Slug::make("ট্যাগ {$tag->id}")],
                ['locale' => 'en', 'name' => $en, 'slug' => Slug::make($en)],
            ]);
        });
    }
}
