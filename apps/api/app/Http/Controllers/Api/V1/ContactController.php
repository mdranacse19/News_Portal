<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\ContactRequest;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ContactController extends ApiController
{
    private const SENT = [
        'bn' => 'ধন্যবাদ! আপনার বার্তা আমাদের কাছে পৌঁছেছে।',
        'en' => 'Thank you! Your message has reached us.',
    ];

    public function store(ContactRequest $request): JsonResponse
    {
        $locale = $this->locale($request);

        // Bots get the same answer, so the honeypot is not revealed.
        if (! $request->isSpam()) {
            ContactMessage::query()->create([
                'name' => strip_tags((string) $request->string('name')->trim()),
                'email' => (string) $request->string('email')->trim(),
                'phone' => $request->filled('phone') ? (string) $request->string('phone')->trim() : null,
                'subject' => $request->filled('subject') ? strip_tags((string) $request->string('subject')->trim()) : null,
                'message' => strip_tags((string) $request->string('message')->trim()),
                'locale' => $locale,
                'status' => 'new',
                'ip' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            ]);
        }

        return $this->json(['message' => self::SENT[$locale] ?? self::SENT['en'], 'meta' => ['locale' => $locale]], 201);
    }
}
