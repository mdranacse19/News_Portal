<?php

namespace App\Rules;

use App\Enums\Permissions as PermissionsEnum;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * Validates a PrimeVue Tree selection: keys may be group slugs, module values
 * or real permission names, and at least one real permission must be present.
 */
class PermissionsExists implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value) || $value === []) {
            $fail('Please select some permissions.');

            return;
        }

        $permissions = PermissionsEnum::all();
        $treeKeys = [...PermissionsEnum::groupSlugs(), ...PermissionsEnum::values()];
        $selected = array_map('strval', array_keys($value));

        foreach ($selected as $key) {
            if (! in_array($key, $treeKeys, true) && ! in_array($key, $permissions, true)) {
                $fail('Invalid permission "'.Str::headline($key).'" selected.');

                return;
            }
        }

        if (array_intersect($selected, $permissions) === []) {
            $fail('Please select some permissions.');
        }
    }
}
