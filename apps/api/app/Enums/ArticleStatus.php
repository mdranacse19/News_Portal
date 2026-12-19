<?php

namespace App\Enums;

/**
 * Editorial workflow: draft → review → scheduled → published → archived.
 */
enum ArticleStatus: string
{
    case DRAFT = 'draft';
    case REVIEW = 'review';
    case SCHEDULED = 'scheduled';
    case PUBLISHED = 'published';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::REVIEW => 'In review',
            self::SCHEDULED => 'Scheduled',
            self::PUBLISHED => 'Published',
            self::ARCHIVED => 'Archived',
        };
    }

    /**
     * PrimeVue Tag severity for the admin UI.
     */
    public function severity(): string
    {
        return match ($this) {
            self::DRAFT => 'secondary',
            self::REVIEW => 'warn',
            self::SCHEDULED => 'info',
            self::PUBLISHED => 'success',
            self::ARCHIVED => 'contrast',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::DRAFT => [self::REVIEW, self::SCHEDULED, self::PUBLISHED, self::ARCHIVED],
            self::REVIEW => [self::DRAFT, self::SCHEDULED, self::PUBLISHED, self::ARCHIVED],
            self::SCHEDULED => [self::DRAFT, self::PUBLISHED, self::ARCHIVED],
            self::PUBLISHED => [self::DRAFT, self::ARCHIVED],
            self::ARCHIVED => [self::DRAFT],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return $next === $this || in_array($next, $this->allowedTransitions(), true);
    }

    /**
     * Going live, scheduling, archiving, or pulling a live story back needs `article_publish`.
     */
    public static function transitionNeedsPublishRight(self $from, self $to): bool
    {
        if ($from === $to) {
            return false;
        }

        $editorial = [self::SCHEDULED, self::PUBLISHED, self::ARCHIVED];

        return in_array($to, $editorial, true) || in_array($from, $editorial, true);
    }

    /**
     * @return list<array{value: string, label: string, severity: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $status) => [
            'value' => $status->value,
            'label' => $status->label(),
            'severity' => $status->severity(),
        ], self::cases());
    }
}
