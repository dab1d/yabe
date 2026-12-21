<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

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
        return $admin->hasAdminPermission('manageUsers') && $profile->isMember() && ! $profile->isAnonymized();
    }

    // US20 / FR.042: admins edit active member accounts; other admins, blocked and deleted accounts stay untouched (BR09)
    public function updateAsAdmin(User $admin, User $profile): bool
    {
        return $admin->hasAdminPermission('manageUsers') && $profile->isMember() && ! $profile->isAnonymized() && ! $profile->is_blocked;
    }

    // M05: only admins reach the admin area
    public function admin(User $authenticatedUser): bool
    {
        return $authenticatedUser->isAdmin();
    }

    public function manageUsers(User $authenticatedUser): bool
    {
        return $authenticatedUser->hasAdminPermission('manageUsers');
    }

    public function manageAuctions(User $authenticatedUser): bool
    {
        return $authenticatedUser->hasAdminPermission('manageAuctions');
    }

    public function manageAdmins(User $authenticatedUser): bool
    {
        return $authenticatedUser->hasAdminPermission('manageAdmins');
    }

    // US21 / FR.043: admins with manageUsers block active member accounts
    public function block(User $authenticatedUser, User $profile): bool
    {
        return $authenticatedUser->hasAdminPermission('manageUsers')
            && $profile->isMember()
            && ! $profile->isAnonymized()
            && ! $profile->is_blocked;
    }

    // US22 / FR.043: admins with manageUsers unblock blocked member accounts; deleted accounts stay blocked (BR09)
    public function unblock(User $authenticatedUser, User $profile): bool
    {
        return $authenticatedUser->hasAdminPermission('manageUsers')
            && $profile->isMember()
            && ! $profile->isAnonymized()
            && $profile->is_blocked;
    }

    // US24: only admins create accounts from the admin area
    public function create(User $authenticatedUser): bool
    {
        return $authenticatedUser->hasAdminPermission('manageUsers');
    }

    // US25 / FR.041: only admins with manageAdmins view permissions; only other admins can change them
    public function viewAdminPermissions(User $authenticatedUser, User $target): bool|Response
    {
        if (! $authenticatedUser->hasAdminPermission('manageAdmins')) {
            return false;
        }

        return $target->isAdmin() ? true : Response::denyAsNotFound();
    }

    public function managePermissions(User $authenticatedUser, User $target): bool|Response
    {
        if (! $authenticatedUser->hasAdminPermission('manageAdmins')) {
            return false;
        }

        if (! $target->isAdmin()) {
            return Response::denyAsNotFound();
        }

        return $authenticatedUser->id !== $target->id;
    }

    // US25 / R519: only admins with manageAdmins demote other admins; an admin cannot demote themselves
    public function demoteAdmin(User $authenticatedUser, User $target): bool|Response
    {
        if (! $authenticatedUser->hasAdminPermission('manageAdmins')) {
            return false;
        }

        if (! $target->isAdmin()) {
            return Response::denyAsNotFound();
        }

        return $authenticatedUser->id !== $target->id;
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
