<?php

namespace App\Services\Ai;

use App\Ai\Agents\DraftAgent;
use App\Ai\Agents\HeadlineAgent;
use App\Ai\Agents\RewriteAgent;
use App\Ai\Agents\SeoAgent;
use App\Ai\Agents\SummaryAgent;
use App\Ai\Agents\TaggingAgent;
use App\Ai\Agents\TranslateAgent;
use App\Http\Controllers\Dashboard\Content\TagController;
use App\Models\AiUsageLog;
use App\Models\Category;
use App\Models\Tag;
use App\Models\TagTranslation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Stevebauman\Purify\Facades\Purify;
use Throwable;

/**
 * Editor-facing AI suggestions. Every call is limited per user, logged without
 * story text, and returns plain values (HTML is sanitised like a saved story).
 * Nothing here writes to an article: the editor decides what to apply.
 */
class WritingAssistant
{
    /** Field limits, matching ArticleRequest. */
    private const LIMITS = ['title' => 255, 'kicker' => 80, 'summary' => 600, 'seo_title' => 70, 'seo_description' => 170];

    /** Switched on and the chosen provider has a key (saved in the panel or in `.env`). */
    public function enabled(): bool
    {
        return AiSettings::enabled() && AiSettings::hasKey(AiSettings::provider());
    }

    /**
     * Sends one tiny request with the current settings so an admin can check the key.
     * Works while the assistant is switched off and reports the provider's problem.
     *
     * @return array{ok: bool, provider: string, model: string|null, ms: int, message: string}
     */
    public function test(User $user): array
    {
        $provider = AiSettings::provider();
        $label = AiSettings::PROVIDERS[$provider] ?? $provider;
        $result = fn (bool $ok, string $message, ?string $model = null, int $ms = 0): array => [
            'ok' => $ok, 'provider' => $provider, 'model' => $model ?? AiSettings::model(), 'ms' => $ms, 'message' => $message,
        ];

        if (! AiSettings::hasKey($provider)) {
            return $result(false, "No API key is set for {$label}.");
        }

        AiSettings::configureSdk();
        $started = hrtime(true);

        try {
            $response = (new SummaryAgent('en'))->prompt(
                "Story:\nThe city council met on Monday and approved a plan to build a new bridge over the river.",
                timeout: AiSettings::timeout(),
            );
        } catch (Throwable $exception) {
            $this->log($user, 'test', null, false);
            Log::warning('AI assistant connection test failed', ['provider' => $provider, 'user_id' => $user->id, 'error' => $exception->getMessage()]);

            $message = Str::limit(str_replace((string) AiSettings::apiKey($provider), '••••', $exception->getMessage()), 240);

            return $result(false, $message !== '' ? $message : "{$label} did not respond.");
        }

        $this->log($user, 'test', $response, true);
        $model = $response->meta->model ?? null;

        return $result(true, "{$label} answered.", is_string($model) ? $model : null, (int) round((hrtime(true) - $started) / 1_000_000));
    }

    /**
     * @param  array{title?: ?string, summary?: ?string, body?: ?string}  $story
     * @return array{headlines: list<string>, kicker: string}
     */
    public function headlines(User $user, string $locale, array $story): array
    {
        $result = $this->run($user, 'headlines', new HeadlineAgent($locale), $this->storyPrompt($story));

        $headlines = collect((array) ($result['headlines'] ?? []))
            ->map(fn (mixed $headline): string => $this->clip($headline, 'title'))
            ->filter()
            ->unique()
            ->take(5)
            ->values()
            ->all();

        $headlines = array_values($headlines);

        return ['headlines' => $headlines, 'kicker' => $this->clip($result['kicker'] ?? '', 'kicker')];
    }

    /**
     * @param  array{title?: ?string, summary?: ?string, body?: ?string}  $story
     * @return array{summary: string}
     */
    public function summary(User $user, string $locale, array $story): array
    {
        $result = $this->run($user, 'summary', new SummaryAgent($locale), $this->storyPrompt($story));

        return ['summary' => $this->clip($result['summary'] ?? '', 'summary')];
    }

    /**
     * @param  array{title?: ?string, summary?: ?string, body?: ?string}  $story
     * @return array{seo_title: string, seo_description: string}
     */
    public function seo(User $user, string $locale, array $story): array
    {
        $result = $this->run($user, 'seo', new SeoAgent($locale), $this->storyPrompt($story));

        return [
            'seo_title' => $this->clip($result['seo_title'] ?? '', 'seo_title'),
            'seo_description' => $this->clip($result['seo_description'] ?? '', 'seo_description'),
        ];
    }

    /**
     * @param  array<string, ?string>  $fields  title, kicker, summary, body, seo_title, seo_description
     * @return array{title: string, kicker: string, summary: string, body: string, seo_title: string, seo_description: string}
     */
    public function translate(User $user, string $from, string $to, array $fields): array
    {
        $source = [];

        foreach (['title', 'kicker', 'summary', 'seo_title', 'seo_description'] as $key) {
            $source[$key] = trim((string) ($fields[$key] ?? ''));
        }

        $source['body'] = Str::limit($this->cleanHtml((string) ($fields['body'] ?? '')), $this->maxInput(), '');

        $result = $this->run($user, 'translate', new TranslateAgent($from, $to), (string) json_encode($source, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return [
            'title' => $this->clip($result['title'] ?? '', 'title'),
            'kicker' => $this->clip($result['kicker'] ?? '', 'kicker'),
            'summary' => $this->clip($result['summary'] ?? '', 'summary'),
            'body' => $this->cleanHtml((string) ($result['body'] ?? '')),
            'seo_title' => $this->clip($result['seo_title'] ?? '', 'seo_title'),
            'seo_description' => $this->clip($result['seo_description'] ?? '', 'seo_description'),
        ];
    }

    /**
     * @return array{text: string}
     */
    public function rewrite(User $user, string $locale, string $action, string $text, ?string $context = null): array
    {
        $prompt = "Passage to rewrite:\n".Str::limit(trim($text), $this->maxInput(), '');

        if (filled($context)) {
            $prompt .= "\n\nStory context:\n".Str::limit($this->plainText((string) $context), intdiv($this->maxInput(), 2), '');
        }

        $result = $this->run($user, 'rewrite', new RewriteAgent($locale, $action), $prompt);

        return ['text' => trim(strip_tags((string) ($result['text'] ?? '')))];
    }

    /**
     * Suggested tags matched to existing ones (new names only for users who may create tags)
     * and a category from the site's list.
     *
     * @param  array{title?: ?string, summary?: ?string, body?: ?string}  $story
     * @return array{tags: list<array{value: int, label: string}>, new_tags: list<string>, category: array{value: int, label: string}|null}
     */
    public function tags(User $user, string $locale, array $story): array
    {
        $categories = Category::query()->with('translations')->orderBy('sort_order')->orderBy('id')->get();
        $names = $categories->mapWithKeys(fn (Category $category): array => [
            $category->id => (string) ($category->translation($locale)?->getAttribute('name') ?? ''),
        ])->filter();

        $result = $this->run($user, 'tags', new TaggingAgent($locale, array_values($names->all())), $this->storyPrompt($story));

        $suggested = collect((array) ($result['tags'] ?? []))
            ->map(fn (mixed $tag): string => Str::limit(trim(ltrim((string) $tag, '#')), 80, ''))
            ->filter()
            ->unique(fn (string $tag): string => mb_strtolower($tag))
            ->take(8)
            ->values();

        $matches = TagTranslation::query()
            ->whereIn(DB::raw('LOWER(name)'), $suggested->map(fn (string $tag): string => mb_strtolower($tag))->all())
            ->get(['tag_id', 'name'])
            ->mapWithKeys(fn (TagTranslation $row): array => [mb_strtolower((string) $row->getAttribute('name')) => (int) $row->getAttribute('tag_id')]);

        $existing = array_values(Tag::query()->with('translations')->whereIn('id', $matches->values()->unique()->all())->get()
            ->map(fn (Tag $tag): array => TagController::option($tag))
            ->all());

        $new = $user->can('tag_create')
            ? array_values($suggested->reject(fn (string $tag): bool => $matches->has(mb_strtolower($tag)))->all())
            : [];

        $categoryName = mb_strtolower(trim((string) ($result['category'] ?? '')));
        $categoryId = $categoryName === '' ? null : $names->search(fn (string $name): bool => mb_strtolower($name) === $categoryName);
        $category = $categoryId === null || $categoryId === false ? null : $categories->firstWhere('id', $categoryId);

        return [
            'tags' => $existing,
            'new_tags' => $new,
            'category' => $category === null ? null : [
                'value' => $category->id,
                'label' => (string) ($category->translated('name') ?? "#{$category->id}"),
            ],
        ];
    }

    /**
     * @return array{title: string, kicker: string, summary: string, body: string}
     */
    public function draft(User $user, string $locale, string $notes, string $length): array
    {
        $prompt = "Reporter's notes:\n".Str::limit(trim($notes), $this->maxInput(), '');

        $result = $this->run($user, 'draft', new DraftAgent($locale, $length), $prompt);

        return [
            'title' => $this->clip($result['title'] ?? '', 'title'),
            'kicker' => $this->clip($result['kicker'] ?? '', 'kicker'),
            'summary' => $this->clip($result['summary'] ?? '', 'summary'),
            'body' => $this->cleanHtml((string) ($result['body'] ?? '')),
        ];
    }

    /**
     * Requests the user has made today.
     */
    public function usedToday(User $user): int
    {
        return AiUsageLog::query()->where('user_id', $user->id)->where('created_at', '>=', now()->startOfDay())->count();
    }

    /**
     * @return array<string, mixed>
     */
    private function run(User $user, string $tool, Agent $agent, string $prompt): array
    {
        if (! $this->enabled()) {
            throw AssistantException::unavailable();
        }

        if (! AiSettings::toolEnabled($tool)) {
            throw AssistantException::toolDisabled();
        }

        $limit = AiSettings::dailyLimit();

        if ($limit > 0 && $this->usedToday($user) >= $limit) {
            throw AssistantException::dailyLimitReached($limit);
        }

        AiSettings::configureSdk();

        try {
            $response = $agent->prompt($prompt, timeout: AiSettings::timeout());
        } catch (Throwable $exception) {
            $this->log($user, $tool, null, false);
            Log::warning('AI assistant request failed', ['tool' => $tool, 'user_id' => $user->id, 'error' => $exception->getMessage()]);

            throw AssistantException::failed();
        }

        $this->log($user, $tool, $response, true);

        return $response instanceof StructuredAgentResponse ? $response->toArray() : [];
    }

    private function log(User $user, string $tool, mixed $response, bool $succeeded): void
    {
        $usage = $response instanceof StructuredAgentResponse ? $response->usage : null;
        $meta = $response instanceof StructuredAgentResponse ? $response->meta : null;

        AiUsageLog::query()->create([
            'user_id' => $user->id,
            'tool' => $tool,
            'provider' => $meta->provider ?? AiSettings::provider(),
            'model' => $meta->model ?? AiSettings::model(),
            'input_tokens' => $usage->inputTokens ?? 0,
            'output_tokens' => $usage->outputTokens ?? 0,
            'succeeded' => $succeeded,
        ]);
    }

    /**
     * @param  array{title?: ?string, summary?: ?string, body?: ?string}  $story
     */
    private function storyPrompt(array $story): string
    {
        $parts = [];

        if (filled($story['title'] ?? null)) {
            $parts[] = 'Headline: '.trim((string) $story['title']);
        }

        if (filled($story['summary'] ?? null)) {
            $parts[] = 'Summary: '.trim((string) $story['summary']);
        }

        $parts[] = "Story:\n".Str::limit($this->plainText((string) ($story['body'] ?? '')), $this->maxInput(), '');

        return implode("\n\n", $parts);
    }

    /**
     * Readable text from editor HTML: block ends become line breaks, tags and entities go.
     */
    private function plainText(string $html): string
    {
        $text = (string) preg_replace('#<(br|/p|/h[1-6]|/li|/blockquote|/div)[^>]*>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace("/[ \t]+/u", ' ', $text);

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $text));
    }

    private function cleanHtml(string $html): string
    {
        $clean = Purify::config('article')->clean($html);

        return is_string($clean) ? trim($clean) : '';
    }

    private function clip(mixed $value, string $field): string
    {
        $text = trim(strip_tags(is_scalar($value) ? (string) $value : ''));

        return Str::limit($text, self::LIMITS[$field], '');
    }

    private function maxInput(): int
    {
        return AiSettings::maxInputChars();
    }
}
