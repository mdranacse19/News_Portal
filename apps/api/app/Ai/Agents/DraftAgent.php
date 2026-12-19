<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * A first draft of a story from a reporter's notes.
 */
class DraftAgent implements Agent, HasStructuredOutput
{
    use NewsroomInstructions, Promptable;

    public const LENGTHS = ['short' => 250, 'standard' => 500, 'long' => 900];

    public function __construct(public string $locale, public string $length = 'standard') {}

    public function instructions(): Stringable|string
    {
        $words = self::LENGTHS[$this->length] ?? self::LENGTHS['standard'];

        return $this->newsroomRules($this->locale).<<<TEXT

            Task: write a first draft of a news story using only the reporter's notes.
            Structure: the most important facts first (inverted pyramid), then detail, background and reaction.
            Use quotes only when they appear in the notes, and attribute them. If the notes are thin, write a shorter story rather than filling gaps.
            Aim for about {$words} words in the body.
            body is HTML using only <p>, <h2>, <h3>, <ul>, <ol>, <li>, <blockquote>, <strong> and <em>.
            Also give a headline (at most 90 characters), a kicker (one to three words) and a one or two sentence summary.
            TEXT;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required(),
            'kicker' => $schema->string()->required(),
            'summary' => $schema->string()->required(),
            'body' => $schema->string()->description('HTML')->required(),
        ];
    }
}
