<?php

namespace App\Enums;

/**
 * Fixed slots in the public layout where banners and ads can appear.
 */
enum AdPlacement: string
{
    case HEADER = 'header';
    case HOME_TOP = 'home_top';
    case HOME_MIDDLE = 'home_middle';
    case HOME_BOTTOM = 'home_bottom';
    case SIDEBAR_TOP = 'sidebar_top';
    case SIDEBAR_BOTTOM = 'sidebar_bottom';
    case ARTICLE_TOP = 'article_top';
    case ARTICLE_INLINE = 'article_inline';
    case ARTICLE_BOTTOM = 'article_bottom';
    case CATEGORY_TOP = 'category_top';
    case FOOTER = 'footer';

    public function label(): string
    {
        return match ($this) {
            self::HEADER => 'Every page — below the menu',
            self::HOME_TOP => 'Homepage — below the top stories',
            self::HOME_MIDDLE => 'Homepage — middle',
            self::HOME_BOTTOM => 'Homepage — bottom',
            self::SIDEBAR_TOP => 'Homepage side column — top',
            self::SIDEBAR_BOTTOM => 'Homepage side column — bottom',
            self::ARTICLE_TOP => 'Story — above the text',
            self::ARTICLE_INLINE => 'Story — in the middle of the text',
            self::ARTICLE_BOTTOM => 'Story — after the text',
            self::CATEGORY_TOP => 'Category and tag pages — top',
            self::FOOTER => 'Every page — above the footer',
        };
    }

    /**
     * Image size that fits the space without scaling, as width×height pixels.
     */
    public function size(): string
    {
        return match ($this) {
            self::SIDEBAR_TOP, self::SIDEBAR_BOTTOM, self::ARTICLE_INLINE => '300×250',
            self::HOME_TOP, self::HOME_MIDDLE, self::HOME_BOTTOM => '970×90 or 970×250',
            default => '728×90',
        };
    }

    /**
     * @return list<array{value: string, label: string, size: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $placement) => [
            'value' => $placement->value,
            'label' => $placement->label(),
            'size' => $placement->size(),
        ], self::cases());
    }
}
