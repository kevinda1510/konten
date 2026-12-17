<?php

namespace App\Policies;

use App\Models\Content;
use App\Models\User;

class ContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Content $content): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function update(User $user, Content $content): bool
    {
        return $user->isAdmin() || $content->user_id === $user->id;
    }

    public function delete(User $user, Content $content): bool
    {
        return $user->isAdmin() || $content->user_id === $user->id;
    }

    public function sync(User $user, Content $content): bool
    {
        return $user->isAdmin() || $content->user_id === $user->id;
    }
}
