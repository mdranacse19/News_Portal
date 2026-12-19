<?php

namespace App\Http\Controllers\Dashboard\Engagement;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Inbox for messages sent through the public contact form.
 */
class ContactMessageController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ContactMessage::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(ContactMessage::STATUSES)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = $filters['search'] ?? null;

        $messages = ContactMessage::query()
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($search, fn (Builder $query, string $term) => $query->where(fn (Builder $inner) => $inner
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('subject', 'like', "%{$term}%")))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (ContactMessage $message): array => [
                'id' => $message->id,
                'name' => $message->name,
                'email' => $message->email,
                'subject' => $message->subject,
                'excerpt' => Str::limit($message->message, 90),
                'locale' => $message->locale,
                'status' => $message->status,
                'created_at' => $message->created_at?->toIso8601String(),
            ]);

        return Inertia::render('dashboard/contact-messages/Index', [
            'messages' => $messages,
            'filters' => ['status' => $filters['status'] ?? null, 'search' => $search],
            'counts' => ContactMessage::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'statuses' => ContactMessage::STATUSES,
        ]);
    }

    /**
     * Opening a new message marks it read.
     */
    public function show(Request $request, ContactMessage $contactMessage): Response
    {
        Gate::authorize('view', $contactMessage);

        if ($contactMessage->status === 'new' && $request->user()?->can('update', $contactMessage)) {
            $contactMessage->update(['status' => 'read', 'read_at' => now(), 'handled_by' => $request->user()->id]);
        }

        $contactMessage->load('handler:id,name');

        return Inertia::render('dashboard/contact-messages/Show', [
            'message' => [
                'id' => $contactMessage->id,
                'name' => $contactMessage->name,
                'email' => $contactMessage->email,
                'phone' => $contactMessage->phone,
                'subject' => $contactMessage->subject,
                'message' => $contactMessage->message,
                'locale' => $contactMessage->locale,
                'status' => $contactMessage->status,
                'ip' => $contactMessage->ip,
                'user_agent' => $contactMessage->user_agent,
                'created_at' => $contactMessage->created_at?->toIso8601String(),
                'read_at' => $contactMessage->read_at?->toIso8601String(),
                'handler' => $contactMessage->handler?->name,
            ],
            'statuses' => ContactMessage::STATUSES,
        ]);
    }

    public function update(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        Gate::authorize('update', $contactMessage);

        $status = $request->validate(['status' => ['required', Rule::in(ContactMessage::STATUSES)]])['status'];

        $contactMessage->update([
            'status' => $status,
            'read_at' => $contactMessage->read_at ?? ($status === 'new' ? null : now()),
            'handled_by' => $request->user()?->id,
        ]);

        $this->toast('Message marked as '.$status.'.');

        return back();
    }

    public function destroy(ContactMessage $contactMessage): RedirectResponse
    {
        Gate::authorize('delete', $contactMessage);

        $contactMessage->delete();

        $this->toast('Message was deleted.');

        return to_route('contact-messages.index');
    }
}
