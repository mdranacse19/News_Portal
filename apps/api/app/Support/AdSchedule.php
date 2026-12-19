<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Where a scheduled banner / ad stands right now.
 */
class AdSchedule
{
    public static function status(bool $active, ?CarbonInterface $startsAt, ?CarbonInterface $endsAt): string
    {
        return match (true) {
            ! $active => 'off',
            $endsAt !== null && $endsAt->isPast() => 'ended',
            $startsAt !== null && $startsAt->isFuture() => 'scheduled',
            default => 'live',
        };
    }
}
