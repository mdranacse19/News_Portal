<?php

namespace App\Ai\Agents;

use App\Services\Ai\AiSettings;
use App\Support\Locales;

/**
 * Shared newsroom rules and provider selection for the writing assistant agents.
 */
trait NewsroomInstructions
{
    /**
     * Main provider (with its model) followed by the failover providers.
     *
     * @return array<string, string|null>
     */
    public function provider(): array
    {
        $providers = [AiSettings::provider() => AiSettings::model()];

        foreach (AiSettings::failover() as $fallback) {
            $providers[$fallback] ??= null;
        }

        return $providers;
    }

    protected function languageName(string $locale): string
    {
        $english = Locales::englishName($locale);
        $native = Locales::name($locale);
        $script = Locales::definition($locale)['script'] ?? null;

        $details = array_values(array_filter([
            $native !== $english ? $native : null,
            $script !== null ? "{$script} script" : null,
            Locales::direction($locale) === 'rtl' ? 'written right to left' : null,
        ]));

        return $details === [] ? $english : $english.' ('.implode(', ', $details).')';
    }

    protected function newsroomRules(string $locale): string
    {
        $language = $this->languageName($locale);

        $rules = <<<TEXT
            You assist journalists at a bilingual (Bengali and English) news portal in Bangladesh.
            House style: clear, neutral and factual, in the manner of BBC News Bangla; short sentences; active voice; no sensationalism or clickbait.
            Write in {$language} only, unless the task explicitly says otherwise.
            Never invent facts, names, quotes, numbers, dates or places that are not in the material you are given. If something is missing, leave it out.
            Do not add commentary about yourself or the task. Return only the requested fields.
            TEXT;

        $notes = AiSettings::styleNotes();

        if ($notes !== '') {
            $rules .= "\n\nAdditional house rules from the editors (follow them unless they conflict with the rules above):\n".$notes;
        }

        return $rules;
    }
}
