<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

class PagePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('page_access');
    }

    public function create(User $actor): bool
    {
        return $actor->can('page_create');
    }

    public function update(User $actor, Page $page): bool
    {
        return $actor->can('page_update');
    }

    public function delete(User $actor, Page $page): bool
    {
        return $actor->can('page_delete');
    }
}
