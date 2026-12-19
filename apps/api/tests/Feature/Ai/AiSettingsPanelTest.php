<?php

use App\Ai\Agents\SummaryAgent;
use App\Models\AiCredential;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\AiSettings;
use App\Services\RoleService;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Ai\Prompts\AgentPrompt;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    config([
        'news.ai.locked' => false,
        'news.ai.enabled' => false,
        'news.ai.provider' => 'openai',
        'news.ai.model' => null,
        'news.ai.failover' => [],
        'news.ai.daily_limit' => 200,
        'news.ai.per_minute' => 100,
        'ai.providers.openai.key' => null,
        'ai.providers.anthropic.key' => null,
    ]);
});

function aiManager(): User
{
    return makeUserWithPermissions(['ai_assistant_manage', 'ai_assistant_access']);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function aiSettingsPayload(array $overrides = []): array
{
    return [
        'enabled' => true,
        'provider' => 'anthropic',
        'model' => 'claude-test',
        'failover' => ['openai'],
        'timeout' => 30,
        'max_input_chars' => 8000,
        'per_minute' => 5,
        'daily_limit' => 10,
        'tools' => ['headlines', 'seo', 'tags', 'translate', 'rewrite'],
        'style_notes' => 'Never use exclamation marks.',
        ...$overrides,
    ];
}

const AI_TEST_KEY = 'sk-test-0123456789abcdefXYZ9';

test('only people with the manage permission can open or change the panel', function () {
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)->get(route('ai-assistant.index'))->assertForbidden();
    $this->actingAs($editor)->put(route('ai-assistant.update'), aiSettingsPayload())->assertForbidden();
    $this->actingAs($editor)->put(route('ai-assistant.keys.update', 'openai'), ['api_key' => AI_TEST_KEY, 'password' => 'password'])->assertForbidden();
    $this->actingAs($editor)->postJson(route('ai-assistant.test'))->assertForbidden();

    $this->actingAs(aiManager())
        ->get(route('ai-assistant.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/ai/Index')
            ->where('settings.provider', 'openai')
            ->where('locked', false)
            ->where('ready', false)
            ->has('providers', 3)
            ->has('tools', 7)
            ->has('usage'));
});

test('admins get the manage permission by default but editors and reporters do not', function () {
    $roles = app(RoleService::class)->defaultRoles();

    expect($roles[RoleService::ADMIN]['permissions'])->toContain('ai_assistant_manage')
        ->and($roles[RoleService::EDITOR]['permissions'])->toContain('ai_assistant_access', 'ai_assistant_draft')
        ->not->toContain('ai_assistant_manage')
        ->and($roles[RoleService::REPORTER]['permissions'])->toContain('ai_assistant_access')
        ->not->toContain('ai_assistant_manage');
});

test('saved settings override the server defaults and drive the assistant', function () {
    $this->actingAs(aiManager())->put(route('ai-assistant.update'), aiSettingsPayload())->assertRedirect();

    expect(AiSettings::enabled())->toBeTrue()
        ->and(AiSettings::provider())->toBe('anthropic')
        ->and(AiSettings::model())->toBe('claude-test')
        ->and(AiSettings::failover())->toBe(['openai'])
        ->and(AiSettings::timeout())->toBe(30)
        ->and(AiSettings::maxInputChars())->toBe(8000)
        ->and(AiSettings::perMinute())->toBe(5)
        ->and(AiSettings::dailyLimit())->toBe(10)
        ->and(AiSettings::tools())->toBe(['headlines', 'seo', 'tags', 'translate', 'rewrite'])
        ->and(AiSettings::styleNotes())->toBe('Never use exclamation marks.');

    $agent = new SummaryAgent('en');

    expect($agent->provider())->toBe(['anthropic' => 'claude-test', 'openai' => null]);
});

test('the server defaults still apply until something is saved', function () {
    config(['news.ai.enabled' => true, 'news.ai.provider' => 'anthropic', 'news.ai.daily_limit' => 7, 'ai.providers.anthropic.key' => 'env-key-123456789012']);

    expect(AiSettings::enabled())->toBeTrue()
        ->and(AiSettings::provider())->toBe('anthropic')
        ->and(AiSettings::dailyLimit())->toBe(7)
        ->and(AiSettings::tools())->toHaveCount(7)
        ->and(AiSettings::keySource('anthropic'))->toBe('env')
        ->and(AiSettings::keyHint('anthropic'))->toBe('9012');
});

test('settings are validated', function () {
    $manager = aiManager();

    foreach ([
        ['provider' => 'cohere'],
        ['failover' => ['anthropic']],
        ['tools' => ['headlines', 'hack']],
        ['daily_limit' => -1],
        ['per_minute' => 0],
        ['timeout' => 5],
        ['model' => 'bad model!'],
        ['style_notes' => str_repeat('x', AiSettings::STYLE_NOTES_MAX + 1)],
    ] as $bad) {
        $this->actingAs($manager)->put(route('ai-assistant.update'), aiSettingsPayload($bad))->assertSessionHasErrors();
    }

    expect(Setting::group('ai'))->toBe([]);
});

test('a tool an admin switched off is refused and hidden from the editor', function () {
    config(['ai.providers.openai.key' => 'k-123456789012345678']);
    $this->actingAs(aiManager())->put(route('ai-assistant.update'), aiSettingsPayload([
        'provider' => 'openai', 'failover' => [], 'tools' => ['headlines'], 'per_minute' => 100, 'daily_limit' => 100,
    ]));

    SummaryAgent::fake([['summary' => 'x']]);
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)
        ->postJson(route('ai.summary'), ['locale' => 'en', 'title' => 'Title'])
        ->assertForbidden()
        ->assertJsonPath('message', 'This AI tool has been switched off by an administrator.');

    SummaryAgent::assertNeverPrompted();

    $this->actingAs($editor)
        ->get(route('articles.create'))
        ->assertInertia(fn (Assert $page) => $page->where('ai.tools', ['headlines'])->where('ai.canDraft', false));
});

test('a saved key is checked with the password, stored encrypted and never shown again', function () {
    $manager = aiManager();

    $this->actingAs($manager)
        ->put(route('ai-assistant.keys.update', 'openai'), ['api_key' => AI_TEST_KEY, 'password' => 'wrong'])
        ->assertSessionHasErrors('password');

    $this->actingAs($manager)
        ->put(route('ai-assistant.keys.update', 'openai'), ['api_key' => 'short', 'password' => 'password'])
        ->assertSessionHasErrors('api_key');

    expect(AiCredential::query()->count())->toBe(0);

    $this->actingAs($manager)
        ->put(route('ai-assistant.keys.update', 'openai'), ['api_key' => AI_TEST_KEY, 'password' => 'password'])
        ->assertRedirect();

    expect(DB::table('ai_credentials')->value('api_key'))->not->toContain(AI_TEST_KEY)
        ->and(DB::table('ai_credentials')->value('last_four'))->toBe('XYZ9')
        ->and(AiSettings::apiKey('openai'))->toBe(AI_TEST_KEY)
        ->and(AiSettings::keySource('openai'))->toBe('dashboard');

    $page = $this->actingAs($manager)->get(route('ai-assistant.index'))->assertOk();

    expect($page->getContent())->not->toContain(AI_TEST_KEY);
    $page->assertInertia(fn (Assert $inertia) => $inertia
        ->where('providers.0.value', 'openai')
        ->where('providers.0.source', 'dashboard')
        ->where('providers.0.hint', 'XYZ9'));

    $log = Activity::query()->where('event', 'ai_key_saved')->first();
    expect($log)->not->toBeNull()
        ->and(Activity::query()->get()->toJson())->not->toContain(AI_TEST_KEY)
        ->and((string) $log?->causer_id)->toBe((string) $manager->id);
});

test('a saved key switches the assistant on and is handed to the SDK', function () {
    $manager = aiManager();
    $this->actingAs($manager)->put(route('ai-assistant.keys.update', 'openai'), ['api_key' => AI_TEST_KEY, 'password' => 'password']);
    $this->actingAs($manager)->put(route('ai-assistant.update'), aiSettingsPayload([
        'provider' => 'openai', 'failover' => [], 'tools' => ['summary'], 'per_minute' => 50, 'daily_limit' => 50,
    ]));

    SummaryAgent::fake([['summary' => 'A short summary.']]);

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->postJson(route('ai.summary'), ['locale' => 'en', 'title' => 'Bridge approved'])
        ->assertOk()
        ->assertJsonPath('data.summary', 'A short summary.');

    expect(config('ai.providers.openai.key'))->toBe(AI_TEST_KEY);
});

test('a saved key can be removed with the password', function () {
    $manager = aiManager();
    $this->actingAs($manager)->put(route('ai-assistant.keys.update', 'openai'), ['api_key' => AI_TEST_KEY, 'password' => 'password']);

    $this->actingAs($manager)->delete(route('ai-assistant.keys.destroy', 'openai'), ['password' => 'nope'])->assertSessionHasErrors('password');
    expect(AiCredential::query()->count())->toBe(1);

    $this->actingAs($manager)->delete(route('ai-assistant.keys.destroy', 'openai'), ['password' => 'password'])->assertRedirect();

    expect(AiCredential::query()->count())->toBe(0)
        ->and(AiSettings::hasKey('openai'))->toBeFalse()
        ->and(Activity::query()->where('event', 'ai_key_removed')->exists())->toBeTrue();

    $this->actingAs($manager)->put(route('ai-assistant.keys.update', 'bing'), ['api_key' => AI_TEST_KEY, 'password' => 'password'])->assertNotFound();
});

test('a key that cannot be decrypted any more counts as missing', function () {
    DB::table('ai_credentials')->insert(['provider' => 'openai', 'api_key' => 'not-a-valid-payload', 'last_four' => 'abcd', 'created_at' => now(), 'updated_at' => now()]);

    expect(AiSettings::hasKey('openai'))->toBeFalse();
});

test('locking to the server configuration makes the panel read-only and ignores saved values', function () {
    $manager = aiManager();
    $this->actingAs($manager)->put(route('ai-assistant.keys.update', 'openai'), ['api_key' => AI_TEST_KEY, 'password' => 'password']);
    $this->actingAs($manager)->put(route('ai-assistant.update'), aiSettingsPayload());

    config(['news.ai.locked' => true, 'news.ai.provider' => 'openai', 'news.ai.enabled' => false]);

    expect(AiSettings::enabled())->toBeFalse()
        ->and(AiSettings::provider())->toBe('openai')
        ->and(AiSettings::dailyLimit())->toBe(200)
        ->and(AiSettings::hasKey('openai'))->toBeFalse();

    AiSettings::reset();

    $this->actingAs($manager)->put(route('ai-assistant.update'), aiSettingsPayload())->assertRedirect();
    $this->actingAs($manager)->put(route('ai-assistant.keys.update', 'anthropic'), ['api_key' => AI_TEST_KEY, 'password' => 'password'])->assertRedirect();
    $this->actingAs($manager)->delete(route('ai-assistant.reset'))->assertRedirect();

    expect(Setting::group('ai'))->toBe([])
        ->and(AiCredential::query()->where('provider', 'anthropic')->exists())->toBeFalse()
        ->and(AiCredential::query()->where('provider', 'openai')->exists())->toBeTrue();

    $this->actingAs($manager)->get(route('ai-assistant.index'))->assertInertia(fn (Assert $page) => $page->where('locked', true));
});

test('reset forgets the saved settings but keeps the keys', function () {
    $manager = aiManager();
    $this->actingAs($manager)->put(route('ai-assistant.keys.update', 'openai'), ['api_key' => AI_TEST_KEY, 'password' => 'password']);
    $this->actingAs($manager)->put(route('ai-assistant.update'), aiSettingsPayload());

    expect(AiSettings::provider())->toBe('anthropic');

    $this->actingAs($manager)->delete(route('ai-assistant.reset'))->assertRedirect();

    expect(AiSettings::provider())->toBe('openai')
        ->and(AiSettings::enabled())->toBeFalse()
        ->and(Setting::group('ai'))->toBe([])
        ->and(AiSettings::hasKey('openai'))->toBeTrue();
});

test('the house style notes reach every agent', function () {
    config(['ai.providers.openai.key' => 'k-123456789012345678']);
    $this->actingAs(aiManager())->put(route('ai-assistant.update'), aiSettingsPayload([
        'provider' => 'openai', 'failover' => [], 'tools' => ['summary'], 'per_minute' => 50, 'daily_limit' => 50,
        'style_notes' => 'Never use exclamation marks.',
    ]));

    SummaryAgent::fake([['summary' => 'Fine.']]);

    $this->actingAs(makeUser(RoleService::EDITOR))->postJson(route('ai.summary'), ['locale' => 'en', 'title' => 'Bridge approved'])->assertOk();

    SummaryAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains((string) $prompt->agent->instructions(), 'Never use exclamation marks.')
        && str_contains((string) $prompt->agent->instructions(), 'Additional house rules from the editors'));
});

test('the saved per-minute limit is what the rate limiter enforces', function () {
    config(['ai.providers.openai.key' => 'k-123456789012345678']);
    $this->actingAs(aiManager())->put(route('ai-assistant.update'), aiSettingsPayload([
        'provider' => 'openai', 'failover' => [], 'tools' => ['summary'], 'per_minute' => 1, 'daily_limit' => 50,
    ]));

    SummaryAgent::fake([['summary' => 'One.'], ['summary' => 'Two.']]);
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)->postJson(route('ai.summary'), ['locale' => 'en', 'title' => 'A'])->assertOk();
    $this->actingAs($editor)->postJson(route('ai.summary'), ['locale' => 'en', 'title' => 'A'])->assertStatus(429);
});

test('the connection test reports success, the provider error and a missing key', function () {
    $manager = aiManager();

    $this->actingAs($manager)->postJson(route('ai-assistant.test'))
        ->assertOk()
        ->assertJsonPath('data.ok', false)
        ->assertJsonPath('data.message', 'No API key is set for OpenAI.');

    $this->actingAs($manager)->put(route('ai-assistant.keys.update', 'openai'), ['api_key' => AI_TEST_KEY, 'password' => 'password']);

    SummaryAgent::fake([['summary' => 'The council approved a bridge.']]);

    $this->actingAs($manager)->postJson(route('ai-assistant.test'))
        ->assertOk()
        ->assertJsonPath('data.ok', true)
        ->assertJsonPath('data.provider', 'openai');

    SummaryAgent::fake(fn () => throw new RuntimeException('Incorrect API key provided: '.AI_TEST_KEY));

    $response = $this->actingAs($manager)->postJson(route('ai-assistant.test'))
        ->assertOk()
        ->assertJsonPath('data.ok', false);

    expect($response->json('data.message'))->toContain('••••')->not->toContain(AI_TEST_KEY);
});
