<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuctionController extends Controller
{
    public function show(Auction $auction): View
    {
        $this->ensurePublic($auction);

        return view('auctions.show', [
            'auction' => $auction,
            'bids' => $this->bidsFor($auction),
        ]);
    }

    public function bids(Auction $auction): JsonResponse
    {
        $this->ensurePublic($auction);

        return response()->json([
            'bids' => $this->bidsFor($auction),
        ]);
    }

    private function ensurePublic(Auction $auction): void
    {
        abort_unless(in_array($auction->status, ['active', 'ended'], true), 404);
    }

    private function bidsFor(Auction $auction): Collection
    {
        return DB::table('bid')
            ->where('id_auction', $auction->id)
            ->orderBy('bid_date')
            ->orderBy('id')
            ->get(['id', 'amount', 'bid_date']);
    }
}
