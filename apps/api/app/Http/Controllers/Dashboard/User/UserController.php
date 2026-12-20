<?php

namespace App\Http\Controllers\Dashboard\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\Author;
use App\Models\Role;
use App\Models\User;
use App\Notifications\StaffInvitation;
use App\Services\RoleService;
use App\Support\Locales;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(protected RoleService $roles) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        /** @var User $actor */
        $actor = $request->user();
        $search = $request->string('search')->trim()->value();
        $trashed = $request->boolean('trashed');

        $users = User::query()
            ->with('roles:id,name')
            ->when($trashed, fn (Builder $query) => $query->onlyTrashed())
            ->when(! $actor->isDeveloper(), fn (Builder $query) => $query->whereDoesntHave(
                'roles',
                fn (Builder $roles) => $roles->where('name', RoleService::DEVELOPER),
            ))
            ->when($search, fn (Builder $query) => $query->where(
                fn (Builder $inner) => $inner->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"),
            ))
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user): array => $this->listItem($user, $actor));

        return Inertia::render('dashboard/users/Index', [
            'users' => $users,
            'filters' => ['search' => $search, 'trashed' => $trashed],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('dashboard/users/Create', [
            'roles' => $this->roles->assignableRoles(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $invite = $request->boolean('send_invite');
        $data = $request->safe()->only(['name', 'email', 'phone', 'password', 'is_active']);

        if ($invite) {
            // Never used: the invitee picks their own password from the email link.
            $data['password'] = Str::password(40);
        }

        $user = User::query()->create($data);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->syncRoles([Role::query()->findOrFail($request->integer('role_id'))]);

        if ($request->boolean('create_author')) {
            $this->createAuthorFor($user);
        }

        if ($invite) {
            $this->invite($user, $request);
        }

        $this->toast($invite
            ? "{$user->name} was added and emailed a link to choose a password."
            : "{$user->name} was added.");

        return to_route('users.index');
    }

    public function edit(Request $request, User $user): Response
    {
        Gate::authorize('update', $user);

        $isSelf = $request->user()?->is($user) === true;
        $author = Author::query()->with('translations')->where('user_id', $user->id)->first();

        return Inertia::render('dashboard/users/Edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'role_id' => $user->roles()->value('roles.id'),
                'is_self' => $isSelf,
                'has_second_factor' => $user->hasSecondFactor(),
                'author' => $author ? ['id' => $author->id, 'name' => $author->translated('name')] : null,
            ],
            'roles' => $this->roles->assignableRoles(),
            'can' => [
                'reset_two_factor' => ! $isSelf,
                'create_author' => $request->user()?->can('author_create') === true,
            ],
        ]);
    }

    /**
     * Clear a lost authenticator app and passkeys; the user sets up a new
     * second factor at their next sign-in.
     */
    public function resetTwoFactor(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);
        abort_if($request->user()?->is($user), 403, 'Use your own security settings instead.');

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        $user->passkeys()->delete();

        activity('users')->causedBy($request->user())->performedOn($user)->event('two_factor_reset')
            ->log('Reset two-factor sign-in');

        $this->toast("{$user->name}'s two-factor sign-in was reset. They set it up again the next time they sign in.");

        return back();
    }

    public function sendInvite(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $this->invite($user, $request);
        $this->toast("A link to choose a new password was emailed to {$user->email}.");

        return back();
    }

    public function createAuthor(User $user): RedirectResponse
    {
        Gate::authorize('update', $user);
        Gate::authorize('create', Author::class);

        $author = Author::query()->where('user_id', $user->id)->first() ?? $this->createAuthorFor($user);
        $this->toast('Author profile ready. Add a photo and short bio so readers know who wrote the story.');

        return to_route('authors.edit', $author);
    }

    private function createAuthorFor(User $user): Author
    {
        $existing = Author::query()->where('user_id', $user->id)->first();

        if ($existing !== null) {
            return $existing;
        }

        $locale = Locales::default();
        $author = Author::query()->create(['user_id' => $user->id, 'email' => $user->email, 'is_active' => true]);
        $author->translations()->create([
            'locale' => $locale,
            'name' => $user->name,
            'slug' => Slug::unique($user->name, 'author_translations', $locale, 'author_id'),
        ]);

        return $author;
    }

    private function invite(User $user, Request $request): void
    {
        $user->notify(new StaffInvitation(
            PasswordBroker::broker()->createToken($user),
            (string) $request->user()?->name,
        ));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'email', 'phone', 'is_active']);
        $isSelf = $request->user()?->is($user) === true;

        if ($isSelf) {
            $data['is_active'] = true;
        }

        if ($request->filled('password')) {
            Gate::authorize('changePassword', $user);
            $data['password'] = $request->string('password')->value();
        }

        $user->update($data);

        if (! $isSelf) {
            $user->syncRoles([Role::query()->findOrFail($request->integer('role_id'))]);
        }

        $this->toast("{$user->name} was updated.");

        return to_route('users.index');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()?->is($user), 403, 'You cannot remove your own account.');
        Gate::authorize('delete', $user);

        $user->delete();
        $this->toast("{$user->name} was removed.");

        return back();
    }

    public function restore(int $id): RedirectResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $user);

        $user->restore();
        $this->toast("{$user->name} was restored.");

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function listItem(User $user, User $actor): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_active' => $user->is_active,
            'role' => $user->getRoleNames()->first(),
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'deleted_at' => $user->deleted_at?->toIso8601String(),
            'can' => [
                'update' => $actor->can('update', $user),
                'delete' => ! $actor->is($user) && $actor->can('delete', $user),
                'restore' => $user->trashed() && $actor->can('restore', $user),
                'impersonate' => ! $user->trashed() && $actor->isDeveloper() && $actor->id !== $user->id && ! $user->isDeveloper() && $user->is_active,
            ],
        ];
    }
}
