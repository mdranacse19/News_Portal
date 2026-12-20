<?php

namespace App\Policies;

use App\Models\Author;
use App\Models\User;

class AuthorPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('author_access');
    }

    public function create(User $actor): bool
    {
        return $actor->can('author_create');
    }

    public function update(User $actor, Author $author): bool
    {
        return $actor->can('author_update');
    }

    public function delete(User $actor, Author $author): bool
    {
        return $actor->can('author_delete');
    }

    public function restore(User $actor, Author $author): bool
    {
        return $actor->can('author_delete');
    }
}
