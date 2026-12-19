<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * Search result title and description.
 */
class SeoAgent implements Agent, HasStructuredOutput
{
    use NewsroomInstructions, Promptable;

    public function __construct(public string $locale) {}

    public function instructions(): Stringable|string
    {
        return $this->newsroomRules($this->locale).<<<'TEXT'

            Task: write the search engine title and meta description for the story.
            seo_title: at most 60 characters, the most searched-for words first, no site name.
            seo_description: at most 155 characters, one or two sentences that make a reader want to click, without exaggeration.
            TEXT;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'seo_title' => $schema->string()->required(),
            'seo_description' => $schema->string()->required(),
        ];
    }
}
