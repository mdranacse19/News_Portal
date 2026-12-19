<?php

namespace App\Traits\Enum;

use Illuminate\Support\Str;

trait Arrayable
{
    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return array_column(self::cases(), 'name');
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    public static function labelValuePair(): array
    {
        return array_map(fn (self $case): array => [
            'label' => Str::headline($case->value),
            'value' => $case->value,
        ], self::cases());
    }
}
