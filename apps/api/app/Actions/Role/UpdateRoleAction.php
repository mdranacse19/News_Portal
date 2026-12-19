<?php

namespace App\Actions\Role;

use App\Models\Role;
use App\Models\User;
use App\Services\RoleService;

class UpdateRoleAction
{
    public function __construct(protected RoleService $roles) {}

    /**
     * @param  array{name: string, description?: string|null}  $data
     * @param  list<string>  $permissionKeys
     */
    public function execute(Role $role, array $data, array $permissionKeys, User $actor): Role
    {
        $attributes = ['description' => $data['description'] ?? null];

        if (! in_array($role->name, $this->roles->getLockedRoles(), true)) {
            $attributes['name'] = $data['name'];
        }

        $role->update($attributes);

        $permissions = $this->roles->grantablePermissions($permissionKeys, $actor);

        if (! $actor->isDeveloper()) {
            // Non-developers only see permissions they hold, so keep anything
            // already on the role that was hidden from their tree.
            $hidden = $role->permissions()
                ->whereNotIn('name', $actor->permissionNames())
                ->pluck('name')
                ->all();

            $permissions = array_values(array_unique([...$permissions, ...$hidden]));
        }

        $role->syncPermissions($permissions);

        return $role->refresh();
    }
}
