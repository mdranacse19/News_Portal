<?php

namespace Database\Factories;

use App\Enums\MediaType;
use App\Models\MediaFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MediaFile>
 */
class MediaFileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->slug(2);

        return [
            'disk' => 'public',
            'path' => "media/test/{$name}.webp",
            'type' => MediaType::IMAGE,
            'original_name' => "{$name}.webp",
            'mime_type' => 'image/webp',
            'extension' => 'webp',
            'size' => 120_000,
            'width' => 1600,
            'height' => 900,
            'alt' => ['bn' => 'ছবির বিবরণ', 'en' => 'Image description'],
            'caption' => null,
            'variants' => [],
        ];
    }
}
