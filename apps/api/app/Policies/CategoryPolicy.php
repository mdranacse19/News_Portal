<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('category_access');
    }

    public function create(User $actor): bool
    {
        return $actor->can('category_create');
    }

    public function update(User $actor, Category $category): bool
    {
        return $actor->can('category_update');
    }

    public function delete(User $actor, Category $category): bool
    {
        return $actor->can('category_delete');
    }

    public function restore(User $actor, Category $category): bool
    {
        return $actor->can('category_delete');
    }
}
