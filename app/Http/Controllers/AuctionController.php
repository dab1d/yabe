<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\BidNotification;
use App\Models\Category;
use App\Models\Notification;
use App\Models\User;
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
            ['category' => Category::orderBy('name')->pluck('name', 'id')]);
    }

    public function edit(Auction $auction): View
    {
        return view('auctions.edit', [
            'auction' => $auction,
            'category' => Category::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function show(Auction $auction): View
    {
        $this->ensurePublic($auction);

        return view('auctions.show', [
            'auction' => $auction,
            'bids' => $this->bidsFor($auction),
        ]);
    }

    public function follow(Auction $auction): RedirectResponse
    {
        Auth::user()->followedAuctions()->syncWithoutDetaching([$auction->id]);
        return redirect()->route('auctions.show', $auction);
    }

    public function unfollow(Auction $auction): RedirectResponse
    {
        Auth::user()->followedAuctions()->detach($auction->id);
        return redirect()->route('auctions.show', $auction);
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

                $bid = $auction->bids()->create(['amount' => $data['amount'], 'id_bidder' => Auth::id()]);
                $this->notifyParticipants($auction, $bid);
            });
        } catch (QueryException $e) {
            $error = $this->ruleViolation($e) ?? throw $e;
        }

        return $error
            ? $show->withErrors(['amount' => $error])
            : $show->withSuccess('Your bid was placed!');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->auctionRules());

        $auction = DB::transaction(function () use ($data) {
            $auction = Auction::create($this->auctionFields($data) + ['id_owner' => Auth::id()]);
            $auction->item()->create($this->itemFields($data));

            return $auction;
        });

        return redirect()->route('auctions.show', $auction)->withSuccess('Auction created!');
    }

    // US56: AuctionPolicy::update already checked that the user owns it and that it has no bids
    public function update(Request $request, Auction $auction): RedirectResponse
    {
        $data = $request->validate($this->auctionRules());

        DB::transaction(function () use ($auction, $data) {
            $auction->update($this->auctionFields($data));
            $auction->item->update($this->itemFields($data));
        });

        return redirect()->route('auctions.show', $auction)->withSuccess('Auction updated!');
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

    // US48: users get notification on new bid for the auction.
    // The bidder, the owner, blocked and anonymized accounts are skipped.
    private function notifyParticipants(Auction $auction, Bid $bid): void
    {
        $recipients = User::query()
            ->whereIn('id', $auction->bids()->whereNotNull('id_bidder')->distinct()->pluck('id_bidder'))
            ->where('id', '!=', $bid->id_bidder)
            ->where('id', '!=', $auction->id_owner)
            ->where('is_blocked', false)
            ->where('name', '!=', User::DELETED_NAME)
            ->pluck('id');

        foreach ($recipients as $id) {
            $notification = Notification::forceCreate([
                'message' => "A new bid has been placed on the auction \"{$auction->title}\".",
                'is_read' => false,
                'type' => 'newBid',
                'id_user' => $id,
            ]);

            BidNotification::forceCreate([
                'id_notification' => $notification->id,
                'id_bid' => $bid->id,
            ]);
        }
    }

    // Same rules for creating (store) and editing (update) an auction
    private function auctionRules(): array
    {
        return [
            'title'            => ['required', 'string', 'max:255'],
            'description'      => ['required', 'string'],
            'end_date'         => ['required', 'date', 'after:+1 minute'],
            'start_price'      => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'min_increment'    => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'reserve_price'    => ['nullable', 'numeric', 'decimal:0,2', 'gte:start_price', 'max:9999999999.99'],
            'buy_now_price'    => ['nullable', 'numeric', 'decimal:0,2', 'gt:start_price', 'max:9999999999.99'],
            'item_name'        => ['required', 'string', 'max:255'],
            'item_description' => ['required', 'string'],
            'condition'        => ['required', 'in:new,used,refurbished'],
            'id_category'      => ['required', 'integer', 'exists:category,id'],
        ];
    }

    // Form fields that go to the auction table (store and update)
    private function auctionFields(array $data): array
    {
        return [
            'title' => $data['title'],
            'description' => $data['description'],
            'end_date' => $data['end_date'],
            'start_price' => $data['start_price'],
            'min_increment' => $data['min_increment'],
            'reserve_price' => $data['reserve_price'] ?? null,
            'buy_now_price' => $data['buy_now_price'] ?? null,
        ];
    }

    // Form fields that go to the item table (store and update)
    private function itemFields(array $data): array
    {
        return [
            'name' => $data['item_name'],
            'description' => $data['item_description'],
            'id_category' => $data['id_category'],
            'condition' => $data['condition'],
        ];
    }

    private function ensurePublic(Auction $auction): void
    {
        abort_unless($auction->isPublic(), 404);
    }

    private function bidsFor(Auction $auction): Collection
    {
        return $auction->bids()
            ->orderBy('bid_date')
            ->orderBy('id')
            ->get(['id', 'amount', 'bid_date']);
    }
}
