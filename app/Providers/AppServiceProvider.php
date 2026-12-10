<?php

namespace App\Providers;

use App\View\Composers\CategoriesComposer;
use Illuminate\Support\Facades\View;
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
     * Authorization rules live in app/Policies (AuctionPolicy, NotificationPolicy, UserPolicy).
     */
    public function boot(): void
    {
        View::composer('layouts.app', CategoriesComposer::class);
    }
}
