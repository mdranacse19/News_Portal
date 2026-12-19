<?php

use App\Ai\Agents\DraftAgent;
use App\Ai\Agents\HeadlineAgent;
use App\Ai\Agents\RewriteAgent;
use App\Ai\Agents\SeoAgent;
use App\Ai\Agents\SummaryAgent;
use App\Ai\Agents\TaggingAgent;
use App\Ai\Agents\TranslateAgent;
use App\Models\AiUsageLog;
use App\Models\Category;
use App\Models\Tag;
use App\Services\RoleService;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Ai\Prompts\AgentPrompt;

beforeEach(function () {
    config([
        'news.ai.enabled' => true,
        'news.ai.provider' => 'openai',
        'news.ai.failover' => [],
        'news.ai.daily_limit' => 200,
        'news.ai.per_minute' => 100,
        'ai.providers.openai.key' => 'test-key',
    ]);
});

$story = ['locale' => 'bn', 'title' => 'ঢাকায় বৃষ্টি', 'summary' => null, 'body' => '<p>ঢাকায় সকাল থেকে টানা বৃষ্টি হচ্ছে।</p>'];

test('editors get five clean headline options and a kicker', function () use ($story) {
    HeadlineAgent::fake([[
        'headlines' => ['  শিরোনাম এক ', 'শিরোনাম দুই', 'শিরোনাম দুই', '<b>শিরোনাম তিন</b>', 'চার', 'পাঁচ', 'ছয়'],
        'kicker' => 'ঢাকা',
    ]]);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->postJson(route('ai.headlines'), $story)
        ->assertOk()
        ->assertJsonPath('data.headlines', ['শিরোনাম এক', 'শিরোনাম দুই', 'শিরোনাম তিন', 'চার', 'পাঁচ'])
        ->assertJsonPath('data.kicker', 'ঢাকা');

    HeadlineAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains($prompt->prompt, 'ঢাকায় সকাল থেকে টানা বৃষ্টি')
        && ! str_contains($prompt->prompt, '<p>'));
});

test('the summary and seo suggestions are trimmed to the article field limits', function () use ($story) {
    SummaryAgent::fake([['summary' => str_repeat('ক', 700)]]);
    SeoAgent::fake([['seo_title' => str_repeat('a', 90), 'seo_description' => str_repeat('b', 200)]]);

    $user = makeUser(RoleService::REPORTER);

    $summary = $this->actingAs($user)->postJson(route('ai.summary'), $story)->assertOk()->json('data.summary');
    $seo = $this->actingAs($user)->postJson(route('ai.seo'), $story)->assertOk()->json('data');

    expect(mb_strlen($summary))->toBe(600)
        ->and(strlen($seo['seo_title']))->toBe(70)
        ->and(strlen($seo['seo_description']))->toBe(170);
});

test('translation fills every field and sanitises the body like a saved story', function () {
    TranslateAgent::fake([[
        'title' => 'Rain in Dhaka',
        'kicker' => 'Dhaka',
        'summary' => 'It has rained all morning.',
        'body' => '<p>It has rained since morning.</p><script>alert(1)</script><p onclick="x()">More</p>',
        'seo_title' => 'Rain in Dhaka',
        'seo_description' => 'Heavy rain in the capital.',
    ]]);

    $data = $this->actingAs(makeUser(RoleService::EDITOR))
        ->postJson(route('ai.translate'), [
            'from' => 'bn',
            'to' => 'en',
            'fields' => ['title' => 'ঢাকায় বৃষ্টি', 'body' => '<p>ঢাকায় বৃষ্টি।</p>'],
        ])
        ->assertOk()
        ->json('data');

    expect($data['title'])->toBe('Rain in Dhaka')
        ->and($data['body'])->toContain('<p>It has rained since morning.</p>')
        ->and($data['body'])->not->toContain('script')
        ->and($data['body'])->not->toContain('onclick');

    TranslateAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains((string) $prompt->agent->instructions(), 'English'));
});

test('translation needs two different languages and something to translate', function () {
    $this->actingAs(makeUser(RoleService::EDITOR))
        ->postJson(route('ai.translate'), ['from' => 'bn', 'to' => 'bn', 'fields' => ['summary' => 'x']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['to', 'fields.title']);

    TranslateAgent::assertNeverPrompted();
});

test('rewrite returns plain text for the selected passage and asks for the chosen action', function () {
    RewriteAgent::fake([['text' => '<em>A shorter passage.</em>']]);

    $this->actingAs(makeUser(RoleService::REPORTER))
        ->postJson(route('ai.rewrite'), ['locale' => 'en', 'action' => 'shorten', 'text' => 'A rather long passage that goes on.'])
        ->assertOk()
        ->assertJsonPath('data.text', 'A shorter passage.');

    RewriteAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains((string) $prompt->agent->instructions(), 'half as long'));
});

test('rewrite rejects unknown actions', function () {
    $this->actingAs(makeUser(RoleService::REPORTER))
        ->postJson(route('ai.rewrite'), ['locale' => 'en', 'action' => 'poem', 'text' => 'Text'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('action');
});

test('tag suggestions reuse existing tags and pick the category from the site list', function () use ($story) {
    $sport = Category::factory()->named(['bn' => 'খেলা', 'en' => 'Sports'])->create();
    Category::factory()->named(['bn' => 'বিনোদন', 'en' => 'Entertainment'])->create();
    $existing = Tag::factory()->create();
    $existingName = (string) $existing->translation('en')?->getAttribute('name');

    TaggingAgent::fake([
        ['tags' => [strtoupper($existingName), '#Cricket', 'cricket'], 'category' => 'sports'],
        ['tags' => ['Cricket'], 'category' => 'Weather'],
    ]);

    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->postJson(route('ai.tags'), [...$story, 'locale' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.tags.0.value', $existing->id)
        ->assertJsonPath('data.new_tags', ['Cricket'])
        ->assertJsonPath('data.category.value', $sport->id);

    TaggingAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains((string) $prompt->agent->instructions(), 'Sports, Entertainment'));

    $reporterWithoutTagCreate = makeUserWithPermissions(['ai_assistant_access', 'article_access']);

    $this->actingAs($reporterWithoutTagCreate)
        ->postJson(route('ai.tags'), [...$story, 'locale' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.new_tags', [])
        ->assertJsonPath('data.category', null);
});

test('drafts follow the notes, use the chosen length and come back sanitised', function () {
    DraftAgent::fake([[
        'title' => 'Bridge opens',
        'kicker' => 'Transport',
        'summary' => 'A new bridge opened today.',
        'body' => '<h2>Opening</h2><p>The bridge opened.</p><iframe src="https://evil.test"></iframe>',
    ]]);

    $data = $this->actingAs(makeUser(RoleService::EDITOR))
        ->postJson(route('ai.draft'), [
            'locale' => 'en',
            'notes' => 'Bridge over the river opened at 10am. Minister attended. 2 km long.',
            'length' => 'short',
        ])
        ->assertOk()
        ->json('data');

    expect($data['title'])->toBe('Bridge opens')
        ->and($data['body'])->toContain('<h2>Opening</h2>')
        ->and($data['body'])->not->toContain('iframe');

    DraftAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains($prompt->prompt, 'Minister attended')
        && str_contains((string) $prompt->agent->instructions(), 'about 250 words'));
});

test('drafting needs its own permission and enough notes', function () {
    $this->actingAs(makeUser(RoleService::REPORTER))
        ->postJson(route('ai.draft'), ['locale' => 'en', 'notes' => str_repeat('note ', 20), 'length' => 'short'])
        ->assertForbidden();

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->postJson(route('ai.draft'), ['locale' => 'en', 'notes' => 'too short', 'length' => 'epic'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['notes', 'length']);

    DraftAgent::assertNeverPrompted();
});

test('people without the assistant permission are refused', function () use ($story) {
    HeadlineAgent::fake();

    $this->actingAs(makeUser(RoleService::MODERATOR))
        ->postJson(route('ai.headlines'), $story)
        ->assertForbidden();

    HeadlineAgent::assertNeverPrompted();
});

test('the assistant answers 503 while it is switched off or has no api key', function () use ($story) {
    HeadlineAgent::fake();
    $editor = makeUser(RoleService::EDITOR);

    config(['news.ai.enabled' => false]);
    $this->actingAs($editor)->postJson(route('ai.headlines'), $story)
        ->assertStatus(503)
        ->assertJsonPath('message', 'The AI assistant is not switched on for this site.');

    config(['news.ai.enabled' => true, 'ai.providers.openai.key' => null]);
    $this->actingAs($editor)->postJson(route('ai.headlines'), $story)->assertStatus(503);

    HeadlineAgent::assertNeverPrompted();
    expect(AiUsageLog::query()->count())->toBe(0);
});

test('every request is logged with tokens but without story text', function () use ($story) {
    SummaryAgent::fake([['summary' => 'Short.']]);
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)->postJson(route('ai.summary'), $story)->assertOk();

    $log = AiUsageLog::query()->sole();

    expect($log->user_id)->toBe($editor->id)
        ->and($log->tool)->toBe('summary')
        ->and($log->provider)->toBe('openai')
        ->and($log->succeeded)->toBeTrue()
        ->and(json_encode($log->getAttributes()))->not->toContain('বৃষ্টি');
});

test('the daily limit stops further requests with 429', function () use ($story) {
    config(['news.ai.daily_limit' => 2]);
    SummaryAgent::fake([['summary' => 'One.'], ['summary' => 'Two.'], ['summary' => 'Three.']]);
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)->postJson(route('ai.summary'), $story)->assertOk();
    $this->actingAs($editor)->postJson(route('ai.summary'), $story)->assertOk();
    $this->actingAs($editor)->postJson(route('ai.summary'), $story)
        ->assertStatus(429)
        ->assertJsonPath('message', "You have used today's 2 AI requests. Try again tomorrow.");

    SummaryAgent::assertPromptedTimes(2);
});

test('the per minute throttle protects the provider', function () use ($story) {
    config(['news.ai.per_minute' => 1]);
    SummaryAgent::fake([['summary' => 'One.'], ['summary' => 'Two.']]);
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)->postJson(route('ai.summary'), $story)->assertOk();
    $this->actingAs($editor)->postJson(route('ai.summary'), $story)
        ->assertStatus(429)
        ->assertJsonPath('message', 'Too many AI requests. Wait a minute and try again.');
});

test('a provider failure becomes a friendly 502 and is logged as failed', function () use ($story) {
    SummaryAgent::fake(fn () => throw new RuntimeException('upstream exploded with secret details'));
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)->postJson(route('ai.summary'), $story)
        ->assertStatus(502)
        ->assertJsonPath('message', 'The AI service did not respond. Please try again in a moment.')
        ->assertDontSee('secret details');

    expect(AiUsageLog::query()->sole()->succeeded)->toBeFalse();
});

test('agents use the configured provider, model and failover chain', function () {
    config(['news.ai.provider' => 'anthropic', 'news.ai.model' => 'claude-test', 'news.ai.failover' => ['openai', 'gemini']]);

    expect((new SummaryAgent('en'))->provider())->toBe(['anthropic' => 'claude-test', 'openai' => null, 'gemini' => null]);
});

test('the editor page tells the assistant panel whether it may show and draft', function () {
    $this->actingAs(makeUser(RoleService::REPORTER))
        ->get(route('articles.create'))
        ->assertInertia(fn (Assert $page) => $page->where('ai.enabled', true)->where('ai.canDraft', false));

    config(['news.ai.enabled' => false]);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->get(route('articles.create'))
        ->assertInertia(fn (Assert $page) => $page->where('ai.enabled', false)->where('ai.canDraft', true));
});

test('the developer console overview reports 30 days of AI usage without content', function () {
    $editor = makeUser(RoleService::EDITOR, ['name' => 'Desk Editor']);
    AiUsageLog::query()->create(['user_id' => $editor->id, 'tool' => 'summary', 'provider' => 'openai', 'input_tokens' => 120, 'output_tokens' => 30]);
    AiUsageLog::query()->create(['user_id' => $editor->id, 'tool' => 'draft', 'provider' => 'openai', 'input_tokens' => 400, 'output_tokens' => 900, 'succeeded' => false]);
    AiUsageLog::query()->create(['user_id' => $editor->id, 'tool' => 'summary', 'provider' => 'openai', 'input_tokens' => 1, 'output_tokens' => 1])
        ->forceFill(['created_at' => now()->subDays(40)])->save();

    $this->actingAs(makeDeveloper())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->getJson(route('developer.overview'))
        ->assertOk()
        ->assertJsonPath('ai.enabled', true)
        ->assertJsonPath('ai.requests', 2)
        ->assertJsonPath('ai.failed', 1)
        ->assertJsonPath('ai.input_tokens', 520)
        ->assertJsonPath('ai.output_tokens', 930)
        ->assertJsonPath('ai.by_tool', ['draft' => 1, 'summary' => 1])
        ->assertJsonPath('ai.top_users.0', ['name' => 'Desk Editor', 'total' => 2]);
});
