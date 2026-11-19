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
        return view('auctions.show', [
            'auction' => $auction,
            'bids' => $this->bidsFor($auction),
        ]);
    }

    public function bids(Auction $auction): JsonResponse
    {
        return response()->json([
            'bids' => $this->bidsFor($auction),
        ]);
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
