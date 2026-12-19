<?php

namespace App\Enums;

enum MediaType: string
{
    case IMAGE = 'image';
    case VIDEO = 'video';
    case DOCUMENT = 'document';

    public static function fromExtension(string $extension): self
    {
        $extension = strtolower($extension);

        return match (true) {
            in_array($extension, (array) config('news.media.image_mimes'), true) => self::IMAGE,
            in_array($extension, (array) config('news.media.video_mimes'), true) => self::VIDEO,
            default => self::DOCUMENT,
        };
    }
}
