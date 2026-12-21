<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AdminAuctionController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\AuctionController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\AutoBidController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\UserController;
use App\Models\Notification;
use Illuminate\Support\Facades\Route;

// Public pages
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::view('/about', 'pages.about')->name('about');
Route::view('/features', 'pages.features')->name('features');
Route::view('/contacts', 'pages.contacts')->name('contacts');   // US31
Route::get('/advanced-search', [SearchController::class, 'index'])->name('advanced-search');

// Public auction pages
Route::get('/auctions', [AuctionController::class, 'showAuctions'])->name('auctions');
Route::get('/auctions/{auction}', [AuctionController::class, 'show'])
    ->whereNumber('auction')
    ->name('auctions.show');
Route::get('/auctions/{auction}/bids', [AuctionController::class, 'bids'])
    ->whereNumber('auction')
    ->name('auctions.bids');

// Public user profiles
Route::get('/users/{user}', [UserController::class, 'show'])
    ->whereNumber('user')
    ->name('users.show');

// Guest authentication
Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('auth.google.callback');

    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])
        ->middleware('throttle:5,1');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showForgotPasswordForm'])->name('forgot-password');
    Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->name('password.update');

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
});

// Authenticated actions
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->middleware('can:markAsRead,notification')
        ->whereNumber('notification')
        ->name('notifications.read');
    Route::patch('/notifications/{notification}/snooze', [NotificationController::class, 'snooze'])   // R403
        ->middleware('can:snooze,notification')
        ->whereNumber('notification')
        ->name('notifications.snooze');

    Route::middleware('can:admin,App\Models\User')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::view('/', 'admin.index')->name('index');
            Route::get('/users', [AdminUserController::class, 'index'])
                ->middleware('can:manageUsers,App\Models\User')
                ->name('users.index');   // R501
            Route::get('/users/{user}', [AdminUserController::class, 'show'])   // R502
                ->middleware('can:manageUsers,App\Models\User')
                ->whereNumber('user')
                ->name('users.show');
            Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])   // R505
                ->middleware('can:updateAsAdmin,user')
                ->whereNumber('user')
                ->name('users.edit');
            Route::put('/users/{user}', [AdminUserController::class, 'update'])   // R506
                ->middleware('can:updateAsAdmin,user')
                ->whereNumber('user')
                ->name('users.update');
            Route::post('/users/{user}/block', [AdminAccountController::class, 'block'])   // R507
                ->middleware('can:block,user')
                ->whereNumber('user')
                ->name('users.block');
            Route::delete('/users/{user}/block', [AdminAccountController::class, 'unblock'])   // R508
                ->middleware('can:unblock,user')
                ->name('users.unblock');
            Route::middleware('can:manageAdmins,App\Models\User')->group(function () {
                Route::get('/admins', [AdminAccountController::class, 'indexAdmins'])->name('admins.index');
                Route::get('/admins/{user}/permissions', [AdminAccountController::class, 'editPermissions'])
                    ->middleware('can:viewAdminPermissions,user')
                    ->whereNumber('user')
                    ->name('admins.show');  // R510
                Route::put('/admins/{user}/permissions', [AdminAccountController::class, 'updatePermissions'])
                    ->middleware('can:managePermissions,user')
                    ->whereNumber('user')
                    ->name('admins.update');  // R511
                Route::delete('/admins/{user}', [AdminAccountController::class, 'demote'])
                    ->middleware('can:demoteAdmin,user')
                    ->whereNumber('user')
                    ->name('admins.demote');  // R519
            });
            Route::middleware('can:manageAuctions,App\Models\User')->group(function () {
                Route::get('/auctions', [AdminAuctionController::class, 'index'])->name('auctions.index');   // R512
                Route::post('/auctions/{auction}/stop', [AdminAuctionController::class, 'stop'])
                    ->whereNumber('auction')
                    ->name('auctions.stop'); // R513
                Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index'); // R514
                Route::patch('/reports/{report}/resolve', [AdminReportController::class, 'resolve'])
                    ->whereNumber('report')
                    ->name('reports.resolve'); // R515
                Route::patch('/reports/{report}/dismiss', [AdminReportController::class, 'dismiss'])
                    ->whereNumber('report')
                    ->name('reports.dismiss'); // R516
            });
            Route::middleware('can:create,App\Models\User')->group(function () {
                Route::get('/users/create', [AdminAccountController::class, 'create'])->name('users.create');   // R503
                Route::post('/users', [AdminAccountController::class, 'store'])->name('users.store');           // R504
            });
            Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])
                ->middleware('can:deleteAsAdmin,user')
                ->whereNumber('user')
                ->name('users.destroy'); // R509
        });

    Route::middleware('can:create,App\Models\Auction')->group(function () {
        Route::get('/auctions/create', [AuctionController::class, 'create'])->name('auctions.create');
        Route::post('/auctions', [AuctionController::class, 'store'])->name('auctions.store');
    });

    Route::get('/auctions/{auction}/edit', [AuctionController::class, 'edit'])
        ->middleware('can:update,auction')
        ->whereNumber('auction')
        ->name('auctions.edit');
    Route::post('/auctions/{auction}/bids', [AuctionController::class, 'bid'])
        ->middleware('can:bid,auction')
        ->whereNumber('auction')
        ->name('auctions.bid');
    Route::put('/auctions/{auction}/auto-bid', [AutoBidController::class, 'update'])   // R304
        ->middleware('can:bid,auction')
        ->whereNumber('auction')
        ->name('auctions.auto-bid.update');
    Route::delete('/auctions/{auction}/auto-bid', [AutoBidController::class, 'destroy'])   // R305
        ->whereNumber('auction')
        ->name('auctions.auto-bid.destroy');
    Route::post('/auctions/{auction}/buy-now', [AuctionController::class, 'buyNow'])   // R308 / US64
        ->middleware('can:bid,auction')
        ->whereNumber('auction')
        ->name('auctions.buyNow');
    Route::post('/auctions/{auction}/follow', [AuctionController::class, 'follow'])
        ->middleware('can:follow,auction')
        ->whereNumber('auction')
        ->name('auctions.follow');
    Route::delete('/auctions/{auction}/follow', [AuctionController::class, 'unfollow'])
        ->middleware('can:unfollow,auction')
        ->whereNumber('auction')
        ->name('auctions.unfollow');
    Route::post('/auctions/{auction}/reports', [ReportController::class, 'store'])
        ->middleware('can:report,auction')
        ->whereNumber('auction')
        ->name('auctions.report');
    Route::post('/auctions/{auction}/reviews', [ReviewController::class, 'store'])
        ->middleware('can:review,auction')
        ->whereNumber('auction')
        ->name('auctions.reviews.store');
    Route::put('/auctions/{auction}', [AuctionController::class, 'update'])
        ->middleware('can:update,auction')
        ->whereNumber('auction')
        ->name('auctions.update');
    Route::patch('/auctions/{auction}/status', [AuctionController::class, 'updateStatus'])   // R212
        ->middleware('can:changeStatus,auction')
        ->whereNumber('auction')
        ->name('auctions.status');
    Route::delete('/auctions/{auction}', [AuctionController::class, 'destroy'])
        ->middleware('can:delete,auction')
        ->whereNumber('auction')
        ->name('auctions.destroy');

    Route::middleware('can:update,user')->group(function () {
        Route::get('/users/{user}/auctions', [UserController::class, 'myAuctions'])
            ->whereNumber('user')
            ->name('auctions.myAuctions');
        Route::get('/users/{user}/bids', [UserController::class, 'myBids'])
            ->middleware('can:viewBids,user')
            ->whereNumber('user')
            ->name('users.bids');
        Route::get('/users/{user}/notifications', [NotificationController::class, 'index'])   // US32
            ->whereNumber('user')
            ->name('users.notifications');
        Route::delete('/users/{user}/notifications/snoozes/{type}', [NotificationController::class, 'unsnooze'])   // R404
            ->whereNumber('user')
            ->whereIn('type', array_keys(Notification::LABELS))
            ->name('users.notifications.unsnooze');
        Route::get('/users/{user}/followed-auctions', [UserController::class, 'followedAuctions'])
            ->whereNumber('user')
            ->name('users.followedAuctions');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])
            ->whereNumber('user')
            ->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])
            ->whereNumber('user')
            ->name('users.update');
        Route::put('/users/{user}/password', [UserController::class, 'updatePassword'])
            ->whereNumber('user')
            ->name('users.password');
        Route::post('/users/{user}/avatar', [UserController::class, 'storeProfilePicture']) // R117
            ->whereNumber('user')
            ->name('users.profilePicture.store');
    });

    Route::middleware('can:deposit,user')->group(function () {   // US45
        Route::get('/users/{user}/credit', [UserController::class, 'credit'])   // R306
            ->whereNumber('user')
            ->name('users.credit');
        Route::post('/users/{user}/deposits', [UserController::class, 'deposit'])   // R307
            ->whereNumber('user')
            ->name('users.deposits.store');
    });

    Route::delete('/users/{user}', [UserController::class, 'destroy'])   // US04
        ->middleware('can:delete,user')
        ->whereNumber('user')
        ->name('users.destroy');
});
