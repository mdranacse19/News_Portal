<?php

namespace Database\Factories;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'status' => ArticleStatus::DRAFT,
            'is_featured' => false,
            'is_breaking' => false,
            'reading_time' => 3,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Article $article): void {
            if ($article->translations()->exists()) {
                return;
            }

            $en = rtrim(fake()->unique()->sentence(6), '.');
            $article->translations()->createMany([
                [
                    'locale' => 'bn',
                    'title' => "বাংলা শিরোনাম {$article->id}",
                    'slug' => Slug::make("বাংলা শিরোনাম {$article->id}"),
                    'summary' => 'সংক্ষিপ্ত বিবরণ',
                    'body' => '<p>বিস্তারিত সংবাদ।</p>',
                ],
                [
                    'locale' => 'en',
                    'title' => $en,
                    'slug' => Slug::make($en),
                    'summary' => fake()->sentence(12),
                    'body' => '<p>'.fake()->paragraph().'</p>',
                ],
            ]);
        });
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => ArticleStatus::PUBLISHED,
            'published_at' => now()->subHour(),
        ]);
    }

    public function scheduled(?\DateTimeInterface $at = null): static
    {
        return $this->state(fn () => [
            'status' => ArticleStatus::SCHEDULED,
            'publish_at' => $at ?? now()->addDay(),
        ]);
    }

    public function inReview(): static
    {
        return $this->state(fn () => ['status' => ArticleStatus::REVIEW]);
    }

    public function featured(): static
    {
        return $this->state(fn () => ['is_featured' => true]);
    }

    public function breaking(): static
    {
        return $this->state(fn () => ['is_breaking' => true]);
    }

    public function englishOnly(): static
    {
        return $this->afterCreating(fn (Article $article) => $article->translations()->where('locale', 'bn')->delete());
    }
}
