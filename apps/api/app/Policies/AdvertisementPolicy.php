<?php

namespace App\Policies;

use App\Models\Advertisement;
use App\Models\User;

class AdvertisementPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('advertisement_access');
    }

    public function create(User $actor): bool
    {
        return $actor->can('advertisement_create');
    }

    public function update(User $actor, Advertisement $advertisement): bool
    {
        return $actor->can('advertisement_update');
    }

    public function delete(User $actor, Advertisement $advertisement): bool
    {
        return $actor->can('advertisement_delete');
    }
}
