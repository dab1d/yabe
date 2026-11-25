<?php

namespace App\Providers;

use App\Models\User;
use App\Models\Auction;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // BR.101: only authenticated_user rows can own auctions (admins can't)
        Gate::define('sell', fn (User $user) => $user->isMember());

        // US41 / BR01: only members (not admins) can bid, and never on their own auction
        Gate::define('bid', fn (User $user, Auction $auction) => $user->id !== $auction->id_owner && $user->isMember());

        // BR06: only the owner can delete or edit an auction, and only while it has no bids
        $ownerWithoutBids = fn (User $user, Auction $auction) => $user->id === $auction->id_owner && ! $auction->bids()->exists();

        Gate::define('delete-auction', $ownerWithoutBids);
        Gate::define('edit-auction', $ownerWithoutBids);
    }
}
