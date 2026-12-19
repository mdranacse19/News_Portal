<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * One or two sentence summary (the standfirst, also used as meta description fallback).
 */
class SummaryAgent implements Agent, HasStructuredOutput
{
    use NewsroomInstructions, Promptable;

    public function __construct(public string $locale) {}

    public function instructions(): Stringable|string
    {
        return $this->newsroomRules($this->locale).<<<'TEXT'

            Task: write the summary shown under the headline.
            One or two sentences, at most 300 characters, saying what happened and why it matters. Do not repeat the headline word for word.
            TEXT;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'summary' => $schema->string()->required(),
        ];
    }
}
