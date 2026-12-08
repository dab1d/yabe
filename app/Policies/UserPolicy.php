<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function update(User $authenticatedUser, User $profile): bool
    {
        return $authenticatedUser->id === $profile->id;
    }

    // US04 / BR09: members delete only their own account (admins deleting accounts is US23)
    public function delete(User $authenticatedUser, User $profile): bool
    {
        return $authenticatedUser->id === $profile->id && $profile->isMember();
    }
}
