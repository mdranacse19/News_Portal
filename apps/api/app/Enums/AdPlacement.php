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
        return ucwords(str_replace('_', ' ', $this->value));
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $placement) => ['value' => $placement->value, 'label' => $placement->label()], self::cases());
    }
}
