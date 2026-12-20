<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\ContactRequest;
use App\Models\ContactMessage;
use App\Notifications\ContactMessageReceived;
use App\Support\InterfaceCatalog;
use App\Support\SiteSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class ContactController extends ApiController
{
    /** Built-in copy when the interface catalog has no "contact.sent" text. */
    private const SENT = [
        'bn' => 'ধন্যবাদ! আপনার বার্তা আমাদের কাছে পৌঁছেছে।',
        'en' => 'Thank you! Your message has reached us.',
    ];

    public function store(ContactRequest $request): JsonResponse
    {
        $locale = $this->locale($request);

        // Bots get the same answer, so the honeypot is not revealed.
        if (! $request->isSpam()) {
            $contact = ContactMessage::query()->create([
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

            $inbox = SiteSettings::notifyEmail();

            if ($inbox !== null) {
                Notification::route('mail', $inbox)->notify(new ContactMessageReceived($contact));
            }
        }

        $message = app(InterfaceCatalog::class)->text('contact.sent', $locale, self::SENT[$locale] ?? self::SENT['en']);

        return $this->json(['message' => $message, 'meta' => ['locale' => $locale]], 201);
    }
}
