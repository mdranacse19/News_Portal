<?php

namespace App\Actions\Role;

use App\Models\Role;
use App\Services\RoleService;
use Illuminate\Validation\ValidationException;

class DeleteRoleAction
{
    public function __construct(protected RoleService $roles) {}

    public function execute(Role $role): void
    {
        if (in_array($role->name, $this->roles->getLockedRoles(), true) || ! $role->deleteable) {
            throw ValidationException::withMessages(['role' => 'This role cannot be deleted.']);
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages(['role' => 'Move the users of this role to another role first.']);
        }

        $role->syncPermissions([]);
        $role->delete();
    }
}
