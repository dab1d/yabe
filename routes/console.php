<?php

use App\Models\Auction;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('auctions:notify-ending', function () {
    $this->info(Auction::notifyEnding().' notifications created.');
})->purpose('Notify the owner and bidders of auctions that are ending soon');

Schedule::call(static fn () => Auction::closeExpired())
    ->name('close-expired-auctions')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('auctions:notify-ending')
    ->everyFiveMinutes()
    ->withoutOverlapping();
