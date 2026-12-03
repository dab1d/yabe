<?php

use App\Http\Controllers\AuctionController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Home
Route::get('/', [HomeController::class, 'index'])->name('home');

// Auctions (public)
Route::controller(AuctionController::class)->group(function () {
    Route::get('/auctions/{auction}', 'show')->whereNumber('auction')->name('auctions.show');
    Route::get('/auctions/{auction}/bids', 'bids')->whereNumber('auction')->name('auctions.bids');
});

// Auctions (auth required)
Route::middleware(['auth', 'can:create,App\Models\Auction'])->controller(AuctionController::class)->group(function () {
    Route::get('auctions/create', 'create')->name('auctions.create');
    Route::post('auctions', 'store')->name('auctions.store');
});

// Auctions (owner)
Route::middleware('auth')->controller(AuctionController::class)->group(function () {
    Route::get('/auctions/{auction}/edit', 'edit')->middleware('can:update,auction')->whereNumber('auction')->name('auctions.edit');
    Route::post('/auctions/{auction}/bids', 'bid')->middleware('can:bid,auction')->whereNumber('auction')->name('auctions.bid');
    Route::put('/auctions/{auction}','update')->middleware('can:update,auction')->whereNumber('auction')->name('auctions.update');
    Route::delete('/auctions/{auction}', 'destroy')->middleware('can:delete,auction')->whereNumber('auction')->name('auctions.destroy');
});

// Authentication
Route::middleware('guest')->group(function () {
    Route::controller(LoginController::class)->group(function () {
        Route::get('/login', 'showLoginForm')->name('login');
        Route::post('/login', 'authenticate')->middleware('throttle:5,1'); // 5 tentativas/minuto
    });

    Route::controller(RegisterController::class)->group(function () {
        Route::get('/register', 'showRegistrationForm')->name('register');
        Route::post('/register', 'register');
    });
});

Route::middleware('auth')->controller(LogoutController::class)->group(function () {
    Route::post('/logout', 'logout')->name('logout');
});

// Users (US08, US09)
Route::controller(UserController::class)->whereNumber('user')->group(function () {
    Route::get('/users/{user}', 'show')->name('users.show');
    Route::middleware(['auth', 'can:update,user'])->group(function () {
        Route::get('/users/{user}/auctions', 'myAuctions')->name('auctions.myAuctions');
        Route::get('/users/{user}/edit', 'edit')->name('users.edit');
        Route::put('/users/{user}', 'update')->name('users.update');
    });
});

// About Us (US29, R601, public)
Route::view('/about', 'pages.about')->name('about');
