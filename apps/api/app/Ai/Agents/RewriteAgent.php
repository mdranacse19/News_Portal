<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

/**
 * Rewrites a passage selected in the editor.
 */
class RewriteAgent implements Agent, HasStructuredOutput
{
    use NewsroomInstructions, Promptable;

    public const ACTIONS = ['improve', 'shorten', 'expand', 'grammar', 'formal', 'simple'];

    public function __construct(public string $locale, public string $action) {}

    public function instructions(): Stringable|string
    {
        $task = match ($this->action) {
            'shorten' => 'Make it about half as long while keeping every fact.',
            'expand' => 'Make it fuller and smoother using only the information already in it and the story context; do not add new facts.',
            'grammar' => 'Fix spelling, grammar and punctuation only. Change nothing else.',
            'formal' => 'Make the tone more formal and neutral.',
            'simple' => 'Use simpler words and shorter sentences for a general reader.',
            default => 'Make it clearer and tighter in house style.',
        };

        return $this->newsroomRules($this->locale).<<<TEXT

            Task: rewrite the selected passage. {$task}
            Return plain text only (no HTML, no Markdown, no quotation marks around it). Keep paragraph breaks as blank lines.
            The story context, when given, is only for understanding; rewrite only the passage.
            TEXT;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->required(),
        ];
    }
}
