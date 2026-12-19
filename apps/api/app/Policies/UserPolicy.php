<?php

namespace App\Policies;

use App\Models\User;
use App\Services\RoleService;

/**
 * Staff account management. Only Developers may see or manage Developer
 * accounts, and only Developers / Admins may manage Admin accounts.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('user_access');
    }

    public function create(User $actor): bool
    {
        return $actor->can('user_create');
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->can('user_update') && $this->canManage($actor, $target);
    }

    public function changePassword(User $actor, User $target): bool
    {
        return $actor->can('user_password') && $this->canManage($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->id !== $target->id
            && $actor->can('user_delete')
            && $this->canManage($actor, $target);
    }

    public function restore(User $actor, User $target): bool
    {
        return $this->delete($actor, $target);
    }

    private function canManage(User $actor, User $target): bool
    {
        if ($actor->isDeveloper()) {
            return true;
        }

        if ($target->hasRole(RoleService::DEVELOPER)) {
            return false;
        }

        return ! $target->hasRole(RoleService::ADMIN) || $actor->isAdmin();
    }
}
