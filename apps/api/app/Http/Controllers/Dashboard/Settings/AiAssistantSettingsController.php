<?php

namespace App\Http\Controllers\Dashboard\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\AiSettingsRequest;
use App\Models\AiCredential;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\AiSettings;
use App\Services\Ai\AiUsageReport;
use App\Services\Ai\WritingAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administration > AI Assistant: provider, API keys, limits and tool switches.
 * Keys are write-only: the page only ever learns whether one is set and its last four characters.
 */
class AiAssistantSettingsController extends Controller
{
    public function __construct(private readonly WritingAssistant $assistant) {}

    public function index(AiUsageReport $usage): Response
    {
        $providers = [];

        foreach (AiSettings::PROVIDERS as $value => $label) {
            $providers[] = [
                'value' => $value,
                'label' => $label,
                'source' => AiSettings::keySource($value),
                'hint' => AiSettings::keyHint($value),
            ];
        }

        return Inertia::render('dashboard/ai/Index', [
            'settings' => [
                'enabled' => AiSettings::enabled(),
                'provider' => AiSettings::provider(),
                'model' => AiSettings::model() ?? '',
                'failover' => AiSettings::failover(),
                'timeout' => AiSettings::timeout(),
                'max_input_chars' => AiSettings::maxInputChars(),
                'per_minute' => AiSettings::perMinute(),
                'daily_limit' => AiSettings::dailyLimit(),
                'tools' => AiSettings::tools(),
                'style_notes' => AiSettings::styleNotes(),
            ],
            'providers' => $providers,
            'tools' => collect(AiSettings::TOOLS)->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])->values(),
            'styleNotesMax' => AiSettings::STYLE_NOTES_MAX,
            'locked' => AiSettings::locked(),
            'customized' => Setting::group(AiSettings::GROUP) !== [],
            'ready' => $this->assistant->enabled(),
            'usage' => $usage->summary(),
        ]);
    }

    public function update(AiSettingsRequest $request): RedirectResponse
    {
        if ($this->refuseWhenLocked()) {
            return back();
        }

        $data = $request->validated();
        $data['model'] = trim((string) ($data['model'] ?? ''));
        $data['style_notes'] = trim((string) ($data['style_notes'] ?? ''));
        $data['failover'] = array_values($data['failover'] ?? []);
        $data['tools'] = array_values($data['tools'] ?? []);

        foreach (AiSettings::KEYS as $key) {
            Setting::put(AiSettings::GROUP, $key, $data[$key]);
        }

        $this->toast('AI assistant settings were saved.');

        return back();
    }

    /** Forget the panel's values and go back to the `.env` defaults. Saved keys are kept. */
    public function reset(): RedirectResponse
    {
        if ($this->refuseWhenLocked()) {
            return back();
        }

        AiSettings::reset();

        $this->toast('Settings are back to the defaults from the server configuration.');

        return back();
    }

    public function saveKey(Request $request, string $provider): RedirectResponse
    {
        abort_unless(isset(AiSettings::PROVIDERS[$provider]), 404);

        if ($this->refuseWhenLocked()) {
            return back();
        }

        $data = $request->validate([
            'api_key' => ['required', 'string', 'min:16', 'max:400', 'regex:/^\S+$/'],
            'password' => ['required', 'string', 'current_password'],
        ], ['api_key.regex' => 'The key must not contain spaces.']);

        $actor = $this->actor($request);
        $key = (string) $data['api_key'];

        AiCredential::query()->updateOrCreate(
            ['provider' => $provider],
            ['api_key' => $key, 'last_four' => mb_substr($key, -4), 'updated_by' => $actor->id],
        );

        $this->audit($actor, 'ai_key_saved', $provider, 'was saved or replaced');
        $this->toast(AiSettings::PROVIDERS[$provider].' API key was saved.');

        return back();
    }

    public function removeKey(Request $request, string $provider): RedirectResponse
    {
        abort_unless(isset(AiSettings::PROVIDERS[$provider]), 404);

        if ($this->refuseWhenLocked()) {
            return back();
        }

        $request->validate(['password' => ['required', 'string', 'current_password']]);

        $credential = AiCredential::query()->where('provider', $provider)->first();

        if ($credential !== null) {
            $credential->delete();
            $this->audit($this->actor($request), 'ai_key_removed', $provider, 'was removed');
        }

        $this->toast(AiSettings::PROVIDERS[$provider].' API key was removed.');

        return back();
    }

    /** One tiny request with the saved settings, so a new key can be checked right away. */
    public function test(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->assistant->test($this->actor($request))]);
    }

    private function refuseWhenLocked(): bool
    {
        if (! AiSettings::locked()) {
            return false;
        }

        $this->toast('The AI assistant is locked to the server configuration (AI_ASSISTANT_LOCK_ENV). Change the .env file instead.', 'error');

        return true;
    }

    /** Records who changed a key, never the key itself. */
    private function audit(User $actor, string $event, string $provider, string $what): void
    {
        activity('content')
            ->causedBy($actor)
            ->event($event)
            ->withProperties(['provider' => $provider])
            ->log('AI API key for '.AiSettings::PROVIDERS[$provider].' '.$what);
    }

    private function actor(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
