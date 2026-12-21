<?php

namespace App\Policies;

use App\Models\Auction;
use App\Models\User;

class AuctionPolicy
{
    // BR.101: only authenticated_user rows can own auctions (admins can't)
    public function create(User $user): bool
    {
        return $user->isMember();
    }

    // US41 / BR01: only active members (not admins) can bid, and never on their own auction
    public function bid(User $user, Auction $auction): bool
    {
        return $user->id !== $auction->id_owner && $user->isMember();
    }

    // US42: only members can follow a public auction, and never their own.
    public function follow(User $user, Auction $auction): bool
    {
        return $user->isMember() && $user->id !== $auction->id_owner && $auction->isPublic();
    }

    public function unfollow(User $user, Auction $auction): bool
    {
        return $user->followedAuctions()->where('auction.id', $auction->id)->exists();
    }

    // US46: only members can report a public auction, and never their own.
    public function report(User $user, Auction $auction): bool
    {
        return $user->isMember() && $user->id !== $auction->id_owner && $auction->isPublic();
    }

    public function review(User $user, Auction $auction): bool
    {
        return $user->isMember()
            && $user->id !== $auction->id_owner
            && $auction->status === 'ended'
            && $auction->bids()->where('id_bidder', $user->id)->exists()
            && ! $auction->reviews()->where('id_author', $user->id)->exists();
    }

    // US56 / BR06: only the owner may edit an active or draft auction with no bids
    public function update(User $user, Auction $auction): bool
    {
        return in_array($auction->status, ['active', 'draft'], true)
            && $this->ownsWithoutBids($user, $auction);
    }

    // US57 / BR06: same rule as update
    public function delete(User $user, Auction $auction): bool
    {
        return $this->ownsWithoutBids($user, $auction);
    }

    // US58 / R212: only the owner switches between draft and active; ended and stopped auctions are closed for good
    public function changeStatus(User $user, Auction $auction): bool
    {
        return $user->id === $auction->id_owner && in_array($auction->status, ['active', 'draft'], true);
    }

    private function ownsWithoutBids(User $user, Auction $auction): bool
    {
        return $user->id === $auction->id_owner && ! $auction->bids()->exists();
    }
}
