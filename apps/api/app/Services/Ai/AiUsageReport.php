<?php

namespace App\Services\Ai;

use App\Models\AiUsageLog;

/**
 * AI assistant usage over the last 30 days: counts and tokens only, never story text.
 * Shown in the AI Assistant panel and in the Developer Console overview.
 */
class AiUsageReport
{
    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $recent = AiUsageLog::query()->where('created_at', '>=', now()->subDays(30));

        return [
            'enabled' => app(WritingAssistant::class)->enabled(),
            'provider' => AiSettings::provider(),
            'model' => AiSettings::model(),
            'daily_limit' => AiSettings::dailyLimit(),
            'requests' => (clone $recent)->count(),
            'failed' => (clone $recent)->where('succeeded', false)->count(),
            'input_tokens' => (int) (clone $recent)->sum('input_tokens'),
            'output_tokens' => (int) (clone $recent)->sum('output_tokens'),
            'by_tool' => (clone $recent)->selectRaw('tool, COUNT(*) as total')->groupBy('tool')->orderByDesc('total')->orderBy('tool')
                ->pluck('total', 'tool')->map(fn (mixed $total): int => (int) $total)->all(),
            'top_users' => (clone $recent)->whereNotNull('user_id')->with('user:id,name')
                ->selectRaw('user_id, COUNT(*) as total')->groupBy('user_id')->orderByDesc('total')->limit(5)->get()
                ->map(fn (AiUsageLog $row): array => ['name' => $row->user->name ?? '#'.$row->user_id, 'total' => (int) $row->getAttribute('total')])
                ->all(),
        ];
    }
}
