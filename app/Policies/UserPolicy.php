<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function update(User $authenticatedUser, User $profile): bool
    {
        return $authenticatedUser->id === $profile->id;
    }

    // US04 / BR09: members delete only their own account; admin deletion uses deleteAsAdmin.
    public function delete(User $authenticatedUser, User $profile): bool
    {
        return $authenticatedUser->id === $profile->id && $profile->isMember();
    }

    public function deleteAsAdmin(User $admin, User $profile): bool
    {
        // Auction-state eligibility is a domain invariant checked atomically by User::anonymize().
        return $admin->isAdmin() && $profile->isMember() && ! $profile->isAnonymized();
    }

    // US20 / FR.042: admins edit member accounts; other admins and deleted accounts stay untouched (BR.011)
    public function updateAsAdmin(User $admin, User $profile): bool
    {
        return $admin->isAdmin() && $profile->isMember() && ! $profile->isAnonymized();
    }

    // M05: only admins reach the admin area
    public function admin(User $authenticatedUser): bool
    {
        return $authenticatedUser->isAdmin();
    }

    // US21 / FR.043: only admins block accounts (the target state is checked by the controller)
    public function block(User $authenticatedUser, User $profile): bool
    {
        return $authenticatedUser->isAdmin();
    }

    // US24: only admins create accounts from the admin area
    public function create(User $authenticatedUser): bool
    {
        return $authenticatedUser->isAdmin();
    }

    // BR.101: only members have bids, so admins have no bidding history to see
    public function viewBids(User $authenticatedUser, User $profile): bool
    {
        return $authenticatedUser->id === $profile->id && $profile->isMember();
    }

    public function deposit(User $authenticatedUser, User $profile): bool
    {
        return $authenticatedUser->id === $profile->id && $profile->isMember();
    }
}
