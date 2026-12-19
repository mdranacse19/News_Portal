<?php

namespace App\Support\Purify;

use HTMLPurifier_HTMLDefinition;
use Stevebauman\Purify\Definitions\Definition;
use Stevebauman\Purify\Definitions\Html5Definition;

/**
 * HTML5 elements plus the attributes the admin rich editor (Tiptap) needs to
 * read its own output back, e.g. the YouTube embed wrapper.
 */
class NewsHtmlDefinition implements Definition
{
    public static function apply(HTMLPurifier_HTMLDefinition $definition): void
    {
        Html5Definition::apply($definition);

        $definition->addAttribute('div', 'data-youtube-video', 'Text');
        $definition->addAttribute('iframe', 'allowfullscreen', 'Bool');
    }
}
