<?php

namespace App\Policies;

use App\Models\Gallery;
use App\Models\User;

/**
 * Photo and video galleries have separate permissions (gallery_photo_*, gallery_video_*).
 */
class GalleryPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('gallery_photo_access') || $actor->can('gallery_video_access');
    }

    public function viewType(User $actor, string $type): bool
    {
        return $actor->can("gallery_{$type}_access");
    }

    public function create(User $actor, string $type): bool
    {
        return $actor->can("gallery_{$type}_create");
    }

    public function update(User $actor, Gallery $gallery): bool
    {
        return $actor->can("gallery_{$gallery->type}_update");
    }

    public function delete(User $actor, Gallery $gallery): bool
    {
        return $actor->can("gallery_{$gallery->type}_delete");
    }

    public function restore(User $actor, Gallery $gallery): bool
    {
        return $actor->can("gallery_{$gallery->type}_delete");
    }
}
