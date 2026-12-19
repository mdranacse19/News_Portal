<?php

namespace App\Http\Controllers\Dashboard\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\RoleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        $user = User::query()->create($request->safe()->only(['name', 'email', 'phone', 'password', 'is_active']));
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->syncRoles([Role::query()->findOrFail($request->integer('role_id'))]);

        $this->toast("{$user->name} was added.");

        return to_route('users.index');
    }

    public function edit(User $user): Response
    {
        Gate::authorize('update', $user);

        return Inertia::render('dashboard/users/Edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'role_id' => $user->roles()->value('roles.id'),
                'is_self' => request()->user()?->is($user) === true,
            ],
            'roles' => $this->roles->assignableRoles(),
        ]);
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
