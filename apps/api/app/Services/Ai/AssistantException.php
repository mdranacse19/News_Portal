<?php

namespace App\Services\Ai;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A writing assistant request that cannot be served. The message is safe to show to editors.
 */
class AssistantException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status)
    {
        parent::__construct($message);
    }

    public static function unavailable(): self
    {
        return new self('The AI assistant is not switched on for this site.', 503);
    }

    public static function toolDisabled(): self
    {
        return new self('This AI tool has been switched off by an administrator.', 403);
    }

    public static function dailyLimitReached(int $limit): self
    {
        return new self("You have used today's {$limit} AI requests. Try again tomorrow.", 429);
    }

    public static function failed(): self
    {
        return new self('The AI service did not respond. Please try again in a moment.', 502);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], $this->status);
    }
}
