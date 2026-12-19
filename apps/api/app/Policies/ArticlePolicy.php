<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

/**
 * Reporters edit their own stories (`article_update`); desks edit anyone's
 * (`article_update_any`). Going live is a separate right (`article_publish`).
 */
class ArticlePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('article_access');
    }

    public function create(User $actor): bool
    {
        return $actor->can('article_create');
    }

    public function update(User $actor, Article $article): bool
    {
        if ($actor->can('article_update_any')) {
            return true;
        }

        return $actor->can('article_update') && $article->created_by === $actor->id;
    }

    public function delete(User $actor, Article $article): bool
    {
        if (! $actor->can('article_delete')) {
            return false;
        }

        return $actor->can('article_update_any') || $article->created_by === $actor->id;
    }

    public function restore(User $actor, Article $article): bool
    {
        return $this->delete($actor, $article);
    }

    public function publish(User $actor): bool
    {
        return $actor->can('article_publish');
    }

    public function feature(User $actor): bool
    {
        return $actor->can('article_feature');
    }
}
