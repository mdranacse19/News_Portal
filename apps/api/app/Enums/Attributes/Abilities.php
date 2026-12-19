<?php

namespace App\Enums\Attributes;

use Attribute;

#[Attribute]
final class Abilities
{
    /**
     * @param  list<string>  $abilities  The first ability is the module's "access" gate.
     */
    public function __construct(
        public array $abilities,
    ) {}
}
