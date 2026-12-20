<?php

namespace App\Http\Controllers\Dashboard\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuthorRequest;
use App\Models\Author;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AuthorController extends Controller
{
    private const FIELDS = ['name', 'slug', 'designation', 'bio'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Author::class);

        $search = $request->string('search')->trim()->value();
        $trashed = $request->boolean('trashed');

        $authors = Author::query()
            ->with(['translations', 'photo', 'user:id,name'])
            ->withCount('articles')
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->searchTranslations($search)
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Author $author): array => [
                'id' => $author->id,
                'translations' => $author->translationsForForm(['name', 'designation']),
                'email' => $author->email,
                'photo_url' => $author->photo?->variantUrl('thumb'),
                'user' => $author->user?->name,
                'is_active' => $author->is_active,
                'articles_count' => $author->articles_count ?? 0,
            ]);

        return Inertia::render('dashboard/authors/Index', [
            'authors' => $authors,
            'filters' => ['search' => $search, 'trashed' => $trashed],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Author::class);

        return Inertia::render('dashboard/authors/Create', [
            'users' => $this->userOptions(),
            'networks' => Author::SOCIAL_NETWORKS,
        ]);
    }

    public function store(AuthorRequest $request): RedirectResponse
    {
        $author = DB::transaction(function () use ($request): Author {
            $author = Author::query()->create($this->attributes($request));
            $author->syncTranslations($request->translationsFor('author_translations', 'author_id', $author->id, 'name'), 'name');

            return $author;
        });

        $this->toast($author->translated('name').' was added.');

        return to_route('authors.index');
    }

    public function edit(Author $author): Response
    {
        Gate::authorize('update', $author);

        $author->load('photo');

        return Inertia::render('dashboard/authors/Edit', [
            'author' => [
                'id' => $author->id,
                'user_id' => $author->user_id,
                'photo_media_id' => $author->photo_media_id,
                'photo' => $author->photo?->toAdminArray(),
                'email' => $author->email,
                'social' => $author->social ?? [],
                'is_active' => $author->is_active,
                'translations' => $author->translationsForForm(self::FIELDS),
            ],
            'users' => $this->userOptions($author),
            'networks' => Author::SOCIAL_NETWORKS,
        ]);
    }

    public function update(AuthorRequest $request, Author $author): RedirectResponse
    {
        DB::transaction(function () use ($request, $author): void {
            $author->update($this->attributes($request));
            $author->syncTranslations($request->translationsFor('author_translations', 'author_id', $author->id, 'name'), 'name');
        });

        $this->toast($author->refresh()->translated('name').' was saved.');

        return to_route('authors.index');
    }

    public function destroy(Author $author): RedirectResponse
    {
        Gate::authorize('delete', $author);

        // Free the staff account so it can get a new profile while this one is in trash.
        $author->forceFill(['user_id' => null])->save();
        $author->delete();

        $this->toast('Author was moved to trash. Their stories stay online without a byline until you restore them.');

        return back();
    }

    public function restore(int $id): RedirectResponse
    {
        $author = Author::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $author);

        $author->restore();

        $this->toast('Author was restored. Link a staff account again if needed.');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(AuthorRequest $request): array
    {
        $social = array_filter(
            (array) ($request->validated('social') ?? []),
            fn (mixed $url, string $network): bool => filled($url) && in_array($network, Author::SOCIAL_NETWORKS, true),
            ARRAY_FILTER_USE_BOTH,
        );

        return [
            'user_id' => $request->validated('user_id'),
            'photo_media_id' => $request->validated('photo_media_id'),
            'email' => $request->validated('email'),
            'is_active' => $request->boolean('is_active', true),
            'social' => $social ?: null,
        ];
    }

    /**
     * Staff accounts that are not linked to another author yet.
     *
     * @return list<array{value: int, label: string}>
     */
    private function userOptions(?Author $author = null): array
    {
        return array_values(User::query()
            ->whereNotIn('id', Author::query()->whereNotNull('user_id')->when($author, fn ($q) => $q->whereKeyNot($author->id))->select('user_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $user): array => ['value' => $user->id, 'label' => "{$user->name} ({$user->email})"])
            ->all());
    }
}
