<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * Tags and a category for a story. The category must come from the list given.
 */
class TaggingAgent implements Agent, HasStructuredOutput
{
    use NewsroomInstructions, Promptable;

    /**
     * @param  list<string>  $categories
     */
    public function __construct(public string $locale, public array $categories) {}

    public function instructions(): Stringable|string
    {
        $categories = implode(', ', $this->categories);

        return $this->newsroomRules($this->locale).<<<TEXT

            Task: suggest tags and one category for the story.
            Tags: three to six short topics, people, organisations or places that readers would follow. One to three words each, no hashtags.
            Category: exactly one name copied from this list: {$categories}. Use an empty string if none fits.
            TEXT;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'tags' => $schema->array()->items($schema->string())->required(),
            'category' => $schema->string()->required(),
        ];
    }
}
