<?php

namespace App\Providers;

use App\View\Composers\CategoriesComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    private const MAX_PAGE = 1_000_000;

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
        // Laravel's @csrf adds autocomplete="off", which HTML forbids on a hidden input (W3C validator error).
        Blade::directive('csrf', fn () => '<input type="hidden" name="_token" value="<?php echo e(csrf_token()); ?>">');

        // Laravel accepts any ?page= integer, and a huge one overflows the (page - 1) * perPage offset (500).
        // Same rule as Laravel's resolver, capped so the offset always fits in an int.
        Paginator::currentPageResolver(function (string $pageName = 'page'): int {
            $page = filter_var(request()->input($pageName), FILTER_VALIDATE_INT);

            return $page === false || $page < 1 ? 1 : min($page, self::MAX_PAGE);
        });

        View::composer('layouts.app', CategoriesComposer::class);

        View::composer('layouts.app', function ($view) {
            $view->with('unreadNotifications', Auth::check()
                ? Auth::user()->notifications()->notSnoozed()->where('is_read', false)->count()
                : 0);
        });
    }
}
