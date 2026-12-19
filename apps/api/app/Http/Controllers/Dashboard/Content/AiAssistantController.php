<?php

namespace App\Http\Controllers\Dashboard\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\DraftRequest;
use App\Http\Requests\Ai\RewriteRequest;
use App\Http\Requests\Ai\StoryRequest;
use App\Http\Requests\Ai\TranslateRequest;
use App\Models\User;
use App\Services\Ai\WritingAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON endpoints behind the article editor's AI assistant. Results are
 * suggestions only; the editor applies them to the form.
 */
class AiAssistantController extends Controller
{
    public function __construct(private readonly WritingAssistant $assistant) {}

    public function headlines(StoryRequest $request): JsonResponse
    {
        return $this->respond($this->assistant->headlines($this->user($request), $request->string('locale')->value(), $request->story()));
    }

    public function summary(StoryRequest $request): JsonResponse
    {
        return $this->respond($this->assistant->summary($this->user($request), $request->string('locale')->value(), $request->story()));
    }

    public function seo(StoryRequest $request): JsonResponse
    {
        return $this->respond($this->assistant->seo($this->user($request), $request->string('locale')->value(), $request->story()));
    }

    public function tags(StoryRequest $request): JsonResponse
    {
        return $this->respond($this->assistant->tags($this->user($request), $request->string('locale')->value(), $request->story()));
    }

    public function translate(TranslateRequest $request): JsonResponse
    {
        /** @var array<string, ?string> $fields */
        $fields = (array) $request->validated('fields');

        return $this->respond($this->assistant->translate(
            $this->user($request),
            $request->string('from')->value(),
            $request->string('to')->value(),
            $fields,
        ));
    }

    public function rewrite(RewriteRequest $request): JsonResponse
    {
        return $this->respond($this->assistant->rewrite(
            $this->user($request),
            $request->string('locale')->value(),
            $request->string('action')->value(),
            $request->string('text')->value(),
            $request->string('context')->value() ?: null,
        ));
    }

    public function draft(DraftRequest $request): JsonResponse
    {
        return $this->respond($this->assistant->draft(
            $this->user($request),
            $request->string('locale')->value(),
            $request->string('notes')->value(),
            $request->string('length')->value(),
        ));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function respond(array $data): JsonResponse
    {
        return response()->json(['data' => $data]);
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
