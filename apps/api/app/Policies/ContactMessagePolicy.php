<?php

namespace App\Policies;

use App\Models\ContactMessage;
use App\Models\User;

class ContactMessagePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('contact_message_access');
    }

    public function view(User $actor, ContactMessage $message): bool
    {
        return $actor->can('contact_message_access');
    }

    public function update(User $actor, ContactMessage $message): bool
    {
        return $actor->can('contact_message_update');
    }

    public function delete(User $actor, ContactMessage $message): bool
    {
        return $actor->can('contact_message_delete');
    }
}
