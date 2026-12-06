<?php

namespace Database\Factories;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

class NotificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'message' => 'Your auction has ended.',
            // in the past, because of CHECK (creation_date <= CURRENT_TIMESTAMP) inside the test transaction
            'creation_date' => now()->subHour(),
            'is_read' => false,
            'type' => 'auctionEnded',
            // only authenticated_user rows can be notified (admins can't)
            'id_user' => fn () => DB::table('authenticated_user')->orderBy('id_user')->value('id_user'),
        ];
    }

    // Every notification needs exactly one subtype row (deferred generalization trigger); newBid gets it from forBid().
    public function configure(): static
    {
        return $this->withAuctionRow(null);
    }

    // Any type except newBid, about this auction.
    public function forAuction(Auction $auction, string $type = 'auctionEnded'): static
    {
        // shortcut: drops the auction-less row from configure() along with any afterCreating chained before this; add them after it.
        return $this->newInstance(['afterCreating' => collect()])
            ->state(['type' => $type])
            ->withAuctionRow($auction);
    }

    private function withAuctionRow(?Auction $auction): static
    {
        return $this->afterCreating(function (Notification $notification) use ($auction) {
            if ($notification->type !== 'newBid') {
                DB::table('auction_notification')->insert(['id_notification' => $notification->id, 'id_auction' => $auction?->id]);
            }
        });
    }

    // Same notification the trigger notify_new_bid gives the auction owner.
    public function forBid(Bid $bid): static
    {
        return $this->state([
            'type' => 'newBid',
            'message' => 'A new bid has been placed on your auction.',
            'id_user' => $bid->auction->id_owner,
        ])->afterCreating(fn (Notification $notification) => DB::table('bid_notification')
            ->insert(['id_notification' => $notification->id, 'id_bid' => $bid->id]));
    }

    public function read(): static
    {
        return $this->state(['is_read' => true]);
    }
}
