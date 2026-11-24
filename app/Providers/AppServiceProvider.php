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
        // BR.101: only authenticated_user rows can own auctions (admins can't)
        Gate::define('sell', fn (User $user) => DB::table('authenticated_user')->where('id_user', $user->id)->exists());

        // US41 / BR01: only authenticated users (not admins) can bid, and never on their own auction
        Gate::define('bid', fn (User $user, Auction $auction) => $user->id !== $auction->id_owner && DB::table('authenticated_user')->where('id_user', $user->id)->exists());

        Gate::define('delete-auction', fn (User $user, Auction $auction) => $user->id === $auction->id_owner && ! DB::table('bid')->where('id_auction', $auction->id)->exists());
    }
}
