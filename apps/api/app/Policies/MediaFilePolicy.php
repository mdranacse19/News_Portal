<?php

namespace App\Policies;

use App\Models\MediaFile;
use App\Models\User;

class MediaFilePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('media_access');
    }

    public function create(User $actor): bool
    {
        return $actor->can('media_upload');
    }

    public function update(User $actor, MediaFile $media): bool
    {
        return $actor->can('media_update');
    }

    public function delete(User $actor, MediaFile $media): bool
    {
        return $actor->can('media_delete');
    }
}
