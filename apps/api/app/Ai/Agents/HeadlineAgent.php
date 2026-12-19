<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * Five headline options (and a kicker) for a story.
 */
class HeadlineAgent implements Agent, HasStructuredOutput
{
    use NewsroomInstructions, Promptable;

    public function __construct(public string $locale) {}

    public function instructions(): Stringable|string
    {
        return $this->newsroomRules($this->locale).<<<'TEXT'

            Task: suggest five different headlines for the story you are given.
            Each headline is at most 90 characters, states what happened, uses sentence case and has no full stop at the end.
            Vary the angle: the news itself, the people affected, the consequence, the place, the next step.
            Also suggest one kicker: a label of one to three words shown above the headline (for example a place or a topic).
            TEXT;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'headlines' => $schema->array()->items($schema->string())->description('Exactly five headline options.')->required(),
            'kicker' => $schema->string()->description('One to three words.')->required(),
        ];
    }
}
