<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function update(User $authenticatedUser, User $profile): bool
    {
        return $authenticatedUser->id === $profile->id;
    }
}
