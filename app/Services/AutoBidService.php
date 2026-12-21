<?php

namespace App\Services;

use App\Models\Auction;
use App\Models\AutoBid;
use App\Models\Bid;
use Illuminate\Database\QueryException;

class AutoBidService
{
    // US41 / TRAN01: the bid triggers check the rules, lock the auction and move the reserved credit, then the auto-bids (US47) answer
    public function bid(Auction $auction, int $bidderId, float|string $amount): Bid
    {
        $bid = $this->place($auction, $bidderId, $amount);
        $this->resolve($auction);

        return $bid;
    }

    public function resolve(Auction $auction): void
    {
        $this->contest($auction);

        // An auto-bid stops when its max, free credit, or the Buy Now threshold prevents another legal bid.
        $leader = $auction->highestBid()->first();
        if ($leader !== null) {
            $next = round($leader->amount + $auction->min_increment, 2);
            if ($auction->buy_now_price !== null && $next >= (float) $auction->buy_now_price) {
                $auction->autoBids()->where('is_active', true)->update(['is_active' => false]);
                return;
            }

            $stuck = $auction->autoBids()
                ->where('is_active', true)
                ->where('id_user', '!=', $leader->id_bidder)
                ->with('user.authenticatedUser')
                ->get()
                ->filter(fn (AutoBid $autoBid) => min((float) $autoBid->max_amount, $autoBid->user->authenticatedUser->availableBalance()) < $next)
                ->modelKeys();
            AutoBid::whereKey($stuck)->update(['is_active' => false]);
        }
    }

    // US47: works out the end of the auto-bid contest in one go and places at most two bids, so it never loops.
    // The strongest auto-bid wins (highest max, the oldest on a tie) and pays the runner-up's max plus the increment.
    private function contest(Auction $auction): void
    {
        $leader = $auction->highestBid()->first();
        $leaderId = $leader?->id_bidder;
        $increment = (float) $auction->min_increment;
        $next = round($leader ? $leader->amount + $increment : $auction->start_price, 2);
        $maxLegalBid = $auction->buy_now_price === null
            ? null
            : round((float) $auction->buy_now_price - 0.01, 2);

        if ($maxLegalBid !== null && $next > $maxLegalBid) {
            return;
        }

        $contenders = $auction->autoBids()
            ->where('is_active', true)
            // US21: same rule as AuctionPolicy::bid, a blocked user can't bid
            ->whereHas('user', fn ($user) => $user->where('is_blocked', false))
            ->with('user.authenticatedUser')
            ->get()
            ->map(fn (AutoBid $autoBid) => [
                'id' => $autoBid->id,
                'user' => $autoBid->id_user,
                // BR07: never more than the free credit; the leader also gets back the credit held by their current bid
                'cap' => round(min(
                    (float) $autoBid->max_amount,
                    $autoBid->user->authenticatedUser->availableBalance() + ($autoBid->id_user === $leaderId ? (float) $leader->amount : 0),
                    $maxLegalBid ?? PHP_FLOAT_MAX
                ), 2),
            ])
            ->filter(fn (array $c) => $c['user'] === $leaderId || $c['cap'] >= $next)
            ->sortBy([['cap', 'desc'], ['id', 'asc']])
            ->values();

        $winner = $contenders->get(0);
        $runnerUp = $contenders->get(1);

        try {
            if ($winner === null) {
                return;
            }

            if ($winner['user'] !== $leaderId) {
                $this->place($auction, $winner['user'], round(min(
                    $winner['cap'],
                    max($next, ($runnerUp['cap'] ?? 0) + $increment),
                    $maxLegalBid ?? PHP_FLOAT_MAX
                ), 2));

                return;
            }

            // The leader can't raise their own bid (b_check_bid), so the runner-up bids first and the leader answers once.
            // When that answer doesn't fit in one increment, the leader just keeps the current bid.
            $final = round(min($winner['cap'], ($runnerUp['cap'] ?? 0) + $increment, $maxLegalBid ?? PHP_FLOAT_MAX), 2);
            $challenge = round($final - $increment, 2);
            if ($runnerUp !== null && $challenge >= $next) {
                $this->place($auction, $runnerUp['user'], $challenge);
                $this->place($auction, $winner['user'], $final);
            } elseif ($runnerUp !== null && $winner['cap'] >= $next) {
                $this->place($auction, $winner['user'], min($winner['cap'], $maxLegalBid ?? PHP_FLOAT_MAX));
            }
        } catch (QueryException $e) {
            // A bid placed at the same time beat this one and the trigger rejected it; the bid that came in is kept.
            if ($e->getCode() !== 'P0001') {
                throw $e;
            }
        }
    }

    private function place(Auction $auction, int $bidderId, float|string $amount): Bid
    {
        $bid = $auction->bids()->create(['amount' => $amount, 'id_bidder' => $bidderId]);
        $bid->notifyRecipients();

        return $bid;
    }
}
