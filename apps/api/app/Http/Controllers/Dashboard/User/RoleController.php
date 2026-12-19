<?php

namespace App\Http\Controllers\Dashboard\User;

use App\Actions\Role\DeleteRoleAction;
use App\Actions\Role\StoreRoleAction;
use App\Actions\Role\UpdateRoleAction;
use App\Enums\Permissions as PermissionsEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\RoleRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function __construct(protected RoleService $roles) {}

    public function index(Request $request): Response
    {
        return Inertia::render('dashboard/roles/Index', [
            'roles' => $this->roles->search($request),
            'filters' => ['search' => $request->string('search')->value()],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('role_create');

        return Inertia::render('dashboard/roles/Create', [
            'allPermissions' => $this->permissionTree($request->user()),
        ]);
    }

    public function store(RoleRequest $request, StoreRoleAction $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $role = $action->execute(
            ['name' => $request->string('roleName')->trim()->value(), 'description' => $request->input('description')],
            $request->permissionKeys(),
            $actor,
        );

        $this->toast("{$role->name} was created.");

        return to_route('roles.index');
    }

    public function edit(Request $request, Role $role): Response
    {
        Gate::authorize('role_update');
        $readOnly = $this->guardRestricted($role);

        return Inertia::render('dashboard/roles/Edit', [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'name_editable' => ! in_array($role->name, $this->roles->getLockedRoles(), true),
            ],
            'rolePermissions' => $readOnly ? $this->roles->fullAccessSelection() : $this->roles->getRolesPermissions($role),
            'allPermissions' => $this->permissionTree($request->user()),
            'readOnly' => $readOnly,
        ]);
    }

    public function update(RoleRequest $request, Role $role, UpdateRoleAction $action): RedirectResponse
    {
        if ($this->guardRestricted($role)) {
            $this->toast('The Developer role always has full access and cannot be changed.', 'error');

            return back();
        }

        /** @var User $actor */
        $actor = $request->user();

        $role = $action->execute(
            $role,
            ['name' => $request->string('roleName')->trim()->value(), 'description' => $request->input('description')],
            $request->permissionKeys(),
            $actor,
        );

        $this->toast("{$role->name} was updated.");

        return to_route('roles.index');
    }

    public function destroy(Role $role, DeleteRoleAction $action): RedirectResponse
    {
        Gate::authorize('role_delete');
        $this->guardRestricted($role);

        try {
            $action->execute($role);
            $this->toast("{$role->name} was deleted.");
        } catch (ValidationException $e) {
            $this->toast($e->validator->errors()->first(), 'error');
        }

        return back();
    }

    /**
     * Hides roles the user may not manage. Returns true for the read-only Developer role.
     */
    private function guardRestricted(Role $role): bool
    {
        /** @var User|null $user */
        $user = request()->user();

        abort_if(
            ! $user?->isDeveloper() && in_array($role->name, $this->roles->getRestrictedRoles($user), true),
            404,
        );

        return $role->name === RoleService::DEVELOPER;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function permissionTree(?User $user): array
    {
        return PermissionsEnum::byPrimeVueGroup($user?->permissionNames() ?? [], (bool) $user?->isDeveloper());
    }
}
