<?php

namespace App\Policies;

use App\Models\Banner;
use App\Models\User;

class BannerPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('banner_access');
    }

    public function create(User $actor): bool
    {
        return $actor->can('banner_create');
    }

    public function update(User $actor, Banner $banner): bool
    {
        return $actor->can('banner_update');
    }

    public function delete(User $actor, Banner $banner): bool
    {
        return $actor->can('banner_delete');
    }
}
