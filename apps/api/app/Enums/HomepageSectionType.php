<?php

namespace App\Enums;

/**
 * Blocks editors can stack on the homepage (below the lead / latest / popular area).
 */
enum HomepageSectionType: string
{
    case CATEGORY = 'category';
    case LATEST = 'latest';
    case FEATURED = 'featured';
    case POPULAR = 'popular';
    case VIDEO = 'video';
    case PHOTO_GALLERY = 'photo_gallery';
    case VIDEO_GALLERY = 'video_gallery';

    public function label(): string
    {
        return match ($this) {
            self::CATEGORY => 'Category row',
            self::LATEST => 'Latest news',
            self::FEATURED => 'Featured stories',
            self::POPULAR => 'Most read',
            self::VIDEO => 'Video stories',
            self::PHOTO_GALLERY => 'Photo galleries',
            self::VIDEO_GALLERY => 'Video galleries',
        };
    }

    public function listsGalleries(): bool
    {
        return $this === self::PHOTO_GALLERY || $this === self::VIDEO_GALLERY;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $type) => ['value' => $type->value, 'label' => $type->label()], self::cases());
    }
}
