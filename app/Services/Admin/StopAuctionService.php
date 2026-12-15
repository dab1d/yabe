<?php

namespace App\Services\Admin;

use App\Models\Auction;
use App\Models\AuctionNotification;
use App\Models\Bid;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;

class StopAuctionService
{
    private const MESSAGE = 'An auction you own or participate in was stopped by an administrator.';

    public function execute(int $auctionId): bool
    {
        return DB::transaction(function () use ($auctionId): bool {
            $auction = Auction::query()
                ->whereKey($auctionId)
                ->lockForUpdate()
                ->first();

            if ($auction === null || $auction->status !== 'active') {
                return false;
            }

            $auction->status = 'stopped';
            $auction->save();

            $recipients = Bid::query()
                ->where('id_auction', $auction->id)
                ->whereNotNull('id_bidder')
                ->distinct()
                ->pluck('id_bidder')
                ->push($auction->id_owner)
                ->unique();

            foreach ($recipients as $recipientId) {
                $notification = new Notification;
                $notification->message = self::MESSAGE;
                $notification->is_read = false;
                $notification->type = 'auctionStopped';
                $notification->id_user = $recipientId;
                $notification->save();

                $auctionNotification = new AuctionNotification;
                $auctionNotification->id_notification = $notification->id;
                $auctionNotification->id_auction = $auction->id;
                $auctionNotification->save();
            }

            return true;
        });
    }
}
