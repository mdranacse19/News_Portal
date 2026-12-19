<?php

namespace App\Actions\Role;

use App\Models\Role;
use App\Models\User;
use App\Services\RoleService;

class StoreRoleAction
{
    public function __construct(protected RoleService $roles) {}

    /**
     * @param  array{name: string, description?: string|null}  $data
     * @param  list<string>  $permissionKeys
     */
    public function execute(array $data, array $permissionKeys, User $actor): Role
    {
        $role = Role::query()->create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($this->roles->grantablePermissions($permissionKeys, $actor));

        return $role;
    }
}
