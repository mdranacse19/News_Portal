<?php

namespace App\Ai\Agents;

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
        $providers = [(string) config('news.ai.provider') => config('news.ai.model')];

        foreach ((array) config('news.ai.failover') as $fallback) {
            $providers[(string) $fallback] ??= null;
        }

        return $providers;
    }

    protected function languageName(string $locale): string
    {
        return match ($locale) {
            'bn' => 'Bengali (Bangla, Bengali script)',
            'en' => 'English',
            default => $locale,
        };
    }

    protected function newsroomRules(string $locale): string
    {
        $language = $this->languageName($locale);

        return <<<TEXT
            You assist journalists at a bilingual (Bengali and English) news portal in Bangladesh.
            House style: clear, neutral and factual, in the manner of BBC News Bangla; short sentences; active voice; no sensationalism or clickbait.
            Write in {$language} only, unless the task explicitly says otherwise.
            Never invent facts, names, quotes, numbers, dates or places that are not in the material you are given. If something is missing, leave it out.
            Do not add commentary about yourself or the task. Return only the requested fields.
            TEXT;
    }
}
