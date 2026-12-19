<?php

namespace Database\Factories;

use App\Models\Author;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Author>
 */
class AuthorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'social' => ['x' => null, 'facebook' => null],
            'is_active' => true,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Author $author): void {
            $en = fake()->name();
            $author->translations()->createMany([
                ['locale' => 'bn', 'name' => "প্রতিবেদক {$author->id}", 'slug' => Slug::make("প্রতিবেদক {$author->id}"), 'designation' => 'নিজস্ব প্রতিবেদক'],
                ['locale' => 'en', 'name' => $en, 'slug' => Slug::make($en.' '.$author->id), 'designation' => 'Staff Reporter'],
            ]);
        });
    }
}
