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

    /**
     * Desks edit any file; uploaders may fix alt text, caption and credit of their own.
     */
    public function update(User $actor, MediaFile $media): bool
    {
        return $actor->can('media_update')
            || ($actor->can('media_upload') && $media->uploaded_by === $actor->id);
    }

    public function delete(User $actor, MediaFile $media): bool
    {
        return $actor->can('media_delete');
    }

    public function restore(User $actor, MediaFile $media): bool
    {
        return $actor->can('media_delete');
    }

    public function forceDelete(User $actor, MediaFile $media): bool
    {
        return $actor->can('media_delete');
    }
}
