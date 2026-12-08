<?php

namespace App\Console\Commands;

use App\Models\Auction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CloseExpiredAuctions extends Command
{
    protected $signature = 'auctions:close-expired';

    protected $description = 'Close expired auctions and notify their owner and bidders';

    public function handle(): int
    {
        $closed = 0;

        Auction::query()
            ->where('status', 'active')
            ->where('end_date', '<=', now())
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($auctions) use (&$closed): void {
                foreach ($auctions as $auction) {
                    if ($this->closeAuction((int) $auction->id)) {
                        $closed++;
                    }
                }
            });

        $this->info("Closed {$closed} expired auction(s).");

        return self::SUCCESS;
    }

    private function closeAuction(int $auctionId): bool
    {
        return DB::transaction(function () use ($auctionId): bool {
            $auction = Auction::query()
                ->whereKey($auctionId)
                ->where('status', 'active')
                ->where('end_date', '<=', now())
                ->lockForUpdate()
                ->first();

            if (! $auction) {
                return false;
            }

            $highestBid = DB::table('bid')
                ->where('id_auction', $auction->id)
                ->whereNotNull('id_bidder')
                ->when(
                    $auction->reserve_price !== null,
                    fn ($query) => $query->where('amount', '>=', $auction->reserve_price)
                )
                ->orderByDesc('amount')
                ->orderBy('id')
                ->first();

            DB::table('auction')
                ->where('id', $auction->id)
                ->update([
                    'status' => 'ended',
                    'id_winning_bid' => $highestBid?->id,
                ]);

            $participants = DB::table('bid')
                ->where('id_auction', $auction->id)
                ->whereNotNull('id_bidder')
                ->distinct()
                ->pluck('id_bidder');

            $this->createNotification(
                (int) $auction->id_owner,
                'auctionEnded',
                "Your auction {$auction->title} has ended.",
                (int) $auction->id
            );

            foreach ($participants as $participantId) {
                if ($highestBid && (int) $participantId === (int) $highestBid->id_bidder) {
                    $this->createNotification(
                        (int) $participantId,
                        'auctionWon',
                        "You won the auction {$auction->title}.",
                        (int) $auction->id
                    );

                    continue;
                }

                $this->createNotification(
                    (int) $participantId,
                    'auctionEnded',
                    "The auction {$auction->title} has ended.",
                    (int) $auction->id
                );
            }

            return true;
        }, 3);
    }

    private function createNotification(int $userId, string $type, string $message, int $auctionId): void
    {
        $notificationId = DB::table('notification')->insertGetId([
            'message' => $message,
            'is_read' => false,
            'type' => $type,
            'id_user' => $userId,
        ]);

        DB::table('auction_notification')->insert([
            'id_notification' => $notificationId,
            'id_auction' => $auctionId,
        ]);
    }
}
