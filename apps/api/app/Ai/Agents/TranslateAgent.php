<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * Translates every field of a story into the other edition's language.
 */
class TranslateAgent implements Agent, HasStructuredOutput
{
    use NewsroomInstructions, Promptable;

    public function __construct(public string $from, public string $locale) {}

    public function instructions(): Stringable|string
    {
        $from = $this->languageName($this->from);

        return $this->newsroomRules($this->locale).<<<TEXT

            Task: translate a news story from {$from} into the target language, as a professional newsroom translator.
            Keep the meaning, facts, names, numbers and quotes exactly. Use the established spelling of names and places in the target language.
            Write natural news prose, not a word-for-word translation.
            The body is HTML: keep every tag, link and attribute as it is and translate only the text between tags.
            Leave a field empty when the source field is empty.
            TEXT;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required(),
            'kicker' => $schema->string()->required(),
            'summary' => $schema->string()->required(),
            'body' => $schema->string()->description('HTML')->required(),
            'seo_title' => $schema->string()->required(),
            'seo_description' => $schema->string()->required(),
        ];
    }
}
