<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Item;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuctionController extends Controller
{
    public function create(): View
    {
        return view( 'auctions.create',
            ['category' => DB::table('category')->orderBy('name')->pluck('name', 'id')]);
    }
    public function show(Auction $auction): View
    {
        $this->ensurePublic($auction);

        return view('auctions.show', [
            'auction' => $auction,
            'image' => Auction::whereKey($auction->id)->withImage()->value('image_path'),
            'bids' => $this->bidsFor($auction),
        ]);
    }

    // US41: the bid triggers (BR01, BR04, BR07) do the other checks
    public function bid(Request $request, Auction $auction): RedirectResponse
    {
        $this->ensurePublic($auction);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
        ]);

        $show = redirect()->route('auctions.show', $auction);

        try {
            $error = DB::transaction(function () use ($auction, $data) {
                // locks the auction until the bid is saved, so two bids from the same user can't both pass this check
                Auction::lockForUpdate()->find($auction->id);

                if ($auction->bids()->orderByDesc('amount')->value('id_bidder') === Auth::id()) {
                    return 'You are already the highest bidder.';
                }

                $auction->bids()->create(['amount' => $data['amount'], 'id_bidder' => Auth::id()]);
            });
        } catch (QueryException $e) {
            $error = $this->ruleViolation($e) ?? throw $e;
        }

        return $error
            ? $show->withErrors(['amount' => $error])
            : $show->withSuccess('Your bid was placed!');
    }

    public function myAuctions(): View
    {
        return view('auctions.myAuctions', ['auctions' => Auth::user()->auctions()->latest('start_date')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'            => ['required', 'string', 'max:255'],
            'description'      => ['required', 'string'],
            // BR.106: the DB sets start_date at insert time, so leave a margin before it
            'end_date'         => ['required', 'date', 'after:+1 minute'],
            // decimal/max match MoneyValue = NUMERIC(12,2) in schema.sql
            'start_price'      => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'min_increment'    => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'reserve_price'    => ['nullable', 'numeric', 'decimal:0,2', 'gte:start_price', 'max:9999999999.99'],
            'buy_now_price'    => ['nullable', 'numeric', 'decimal:0,2', 'gt:start_price', 'max:9999999999.99'],
            'item_name'        => ['required', 'string', 'max:255'],
            'item_description' => ['required', 'string'],
            'condition'        => ['required', 'in:new,used,refurbished'],
            'id_category'      => ['required', 'integer', 'exists:category,id'],
        ]);

        $auction = DB::transaction(function () use ($data) {
            $auction = Auction::create([
                'title' => $data['title'],
                'description' => $data['description'],
                'end_date' => $data['end_date'],
                'start_price' => $data['start_price'],
                'min_increment' => $data['min_increment'],
                'reserve_price' => $data['reserve_price'] ?? null,
                'buy_now_price' => $data['buy_now_price'] ?? null,
                'id_owner' => Auth::id(),
            ]);

            Item::create([
                'name' => $data['item_name'],
                'description' => $data['item_description'],
                'id_auction' => $auction->id,
                'id_category' => $data['id_category'],
                'condition' => $data['condition'],
            ]);
        return $auction;
        });
            return redirect()->route('auctions.show', $auction ) -> withSuccess('Auction created!');
    }

    public function destroy(Auction $auction) : RedirectResponse
    {
        $auction->delete();
        return redirect()->route('home')->withSuccess('Auction deleted.');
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
