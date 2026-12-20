<?php

namespace App\Policies;

use App\Models\Tag;
use App\Models\User;

class TagPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('tag_access');
    }

    public function create(User $actor): bool
    {
        return $actor->can('tag_create');
    }

    public function update(User $actor, Tag $tag): bool
    {
        return $actor->can('tag_update');
    }

    public function delete(User $actor, Tag $tag): bool
    {
        return $actor->can('tag_delete');
    }

    public function restore(User $actor, Tag $tag): bool
    {
        return $actor->can('tag_delete');
    }
}
