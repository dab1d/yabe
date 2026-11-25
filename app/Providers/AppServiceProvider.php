<?php

namespace App\Providers;

use App\Models\User;
use App\Models\Auction;
use Illuminate\Support\Facades\DB;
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
        $ownerWithoutBids = fn (User $user, Auction $auction) => $user->id === $auction->id_owner && ! DB::table('bid')->where('id_auction', $auction->id)->exists();

        // BR.101: only authenticated_user rows can own auctions (admins can't)
        Gate::define('sell', fn (User $user) => $user->isMember());

        // US41 / BR01: only members (not admins) can bid, and never on their own auction
        Gate::define('bid', fn (User $user, Auction $auction) => $user->id !== $auction->id_owner && $user->isMember());

        Gate::define('delete-auction', $ownerWithoutBids);

        Gate::define('edit-auction', $ownerWithoutBids);
    }
}
