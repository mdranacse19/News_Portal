<?php

namespace App\Enums;

/**
 * Lifecycle of a content language.
 *
 * - active: public site + editor tabs
 * - editorial: editor tabs only, so content can be prepared before launch
 * - archived: hidden everywhere, existing translations are kept
 */
enum LanguageStatus: string
{
    case ACTIVE = 'active';
    case EDITORIAL = 'editorial';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::EDITORIAL => 'Editorial only',
            self::ARCHIVED => 'Archived',
        };
    }

    public function isEditable(): bool
    {
        return $this !== self::ARCHIVED;
    }

    public function isPublic(): bool
    {
        return $this === self::ACTIVE;
    }
}
