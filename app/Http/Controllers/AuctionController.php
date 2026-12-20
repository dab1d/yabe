<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\Category;
use App\Models\User;
use App\Services\AutoBidService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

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
        $auction->loadMissing(['item.category', 'item.images', 'owner', 'highestBid.bidder']);

        return view('auctions.show', [
            'auction' => $auction,
            'sellerRating' => $auction->owner->reviewStats()['rating'],
            'bids' => $this->bidsFor($auction),
            'autoBid' => Auth::user()?->autoBids()->where('id_auction', $auction->id)->first(),
        ]);
    }

    public function showAuctions(): View
    {
        return view('auctions.list', [
            'auctions' => Auction::active()
                ->with(['highestBid', 'item.images'])
                ->orderBy('end_date')
                ->orderBy('id')
                ->get(),
            'title' => 'Auctions',
            'empty' => 'No active auctions found.',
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
    public function bid(Request $request, Auction $auction, AutoBidService $autoBids): RedirectResponse
    {
        $this->ensurePublic($auction);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
        ]);

        $show = redirect()->route('auctions.show', $auction);

        try {
            $autoBids->bid($auction, Auth::id(), $data['amount']);
        } catch (QueryException $e) {
            $error = $this->ruleViolation($e);
            if ($error === null) {
                throw $e;
            }

            return $show->withErrors(['amount' => $error]);
        }

        return $show->withSuccess('Your bid was placed!');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...$this->auctionRules(),
            'images' => ['nullable', 'array', 'max:6'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,gif', 'max:2048'],
        ]);

        $files = isset($data['images']) ? $data['images'] : [];
        $totalSize = array_sum(array_map(fn (UploadedFile $file) => $file->getSize(), $files));
        if ($totalSize > 6 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'images' => 'The images must be no larger than 6 MB in total.',
            ]);
        }

        $paths = [];
        try {
            foreach ($files as $file) {
                $path = $file->store('auction', 'public');
                if ($path === false) {
                    throw ValidationException::withMessages(['images' => 'The images could not be saved.']);
                }

                $paths[] = $path;
            }

            $auction = DB::transaction(function () use ($data, $paths) {
                $auction = Auction::create($this->auctionFields($data) + ['id_owner' => Auth::id()]);
                $item = $auction->item()->create($this->itemFields($data));
                $item->images()->createMany(array_map(fn (string $path) => ['path' => $path], $paths));

                return $auction;
            });
        } catch (Throwable $exception) {
            if ($paths !== []) {
                Storage::disk('public')->delete($paths);
            }

            throw $exception;
        }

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
        $paths = $auction->item?->images()->where('path', 'like', 'auction/%')->pluck('path')->all() ?? [];
        if ($auction->delete() && $paths !== []) {
            Storage::disk('public')->delete($paths);
        }

        return redirect()->route('home')->withSuccess('Auction deleted.');
    }

    public function bids(Auction $auction): JsonResponse
    {
        $this->ensurePublic($auction);

        return response()->json([
            'bids' => $this->bidsFor($auction)->map(fn (Bid $bid) => [
                'id' => $bid->id,
                'amount' => $bid->amount,
                'bid_date' => $bid->bid_date,
                'bidder_name' => $bid->bidder?->name ?? User::DELETED_NAME,
            ]),
        ]);
    }

    // Same rules for creating (store) and editing (update) an auction
    private function auctionRules(): array
    {
        return [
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
            ->with('bidder:id,name')
            ->orderBy('bid_date')
            ->orderBy('id')
            ->get(['id', 'amount', 'bid_date', 'id_bidder']);
    }
}
