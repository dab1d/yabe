<?php

namespace App\Http\Controllers;

use App\Events\FollowedAuctionDeletedNotification;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\Category;
use App\Models\User;
use App\Services\AutoBidService;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

    public function buyNow(Auction $auction): RedirectResponse
    {
        $this->ensurePublic($auction);

        $show = redirect()->route('auctions.show', $auction);

        try {
            DB::transaction(function () use ($auction): void {
                $lockedAuction = Auction::query()
                    ->whereKey($auction->id)
                    ->where('status', 'active')
                    ->whereRaw('end_date > CURRENT_TIMESTAMP')
                    ->lockForUpdate()
                    ->first();

                if ($lockedAuction === null) {
                    throw ValidationException::withMessages([
                        'buy_now' => 'This auction is no longer available for Buy Now.',
                    ]);
                }

                $price = $lockedAuction->buy_now_price;
                if ($price === null) {
                    throw ValidationException::withMessages([
                        'buy_now' => 'Buy Now is not available for this auction.',
                    ]);
                }

                if ($lockedAuction->reserve_price !== null && (float) $price < (float) $lockedAuction->reserve_price) {
                    throw ValidationException::withMessages([
                        'buy_now' => 'The Buy Now price must meet the reserve price.',
                    ]);
                }

                $highestBid = $lockedAuction->bids()->orderByDesc('amount')->first();
                if ($highestBid !== null && (float) $highestBid->amount >= (float) $price) {
                    throw ValidationException::withMessages([
                        'buy_now' => 'Bidding has already reached the Buy Now price.',
                    ]);
                }

                DB::selectOne("SELECT set_config('app.buy_now_auction_id', ?, true)", [(string) $lockedAuction->id]);
                DB::selectOne("SELECT set_config('app.buy_now_bidder_id', ?, true)", [(string) Auth::id()]);

                $lockedAuction->bids()->create([
                    'amount' => $price,
                    'id_bidder' => Auth::id(),
                ]);

                $lockedAuction->forceFill(['status' => 'ended'])->save();

                $transactionId = DB::table('transaction')->insertGetId([
                    'id_user' => Auth::id(),
                    'amount' => $price,
                ]);
                DB::table('payment')->insert([
                    'id_transaction' => $transactionId,
                    'id_auction' => $lockedAuction->id,
                ]);
            });
        } catch (QueryException $e) {
            $error = $this->ruleViolation($e);
            if ($error === null) {
                throw $e;
            }

            return $show->withErrors(['buy_now' => $error]);
        }

        return $show->withSuccess('Purchase completed at '.number_format((float) $auction->buy_now_price, 2).'€.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([...$this->auctionRules(), ...$this->imageRules()]);

        $auction = DB::transaction(function () use ($data) {
            $auction = Auction::create($this->auctionFields($data) + ['id_owner' => Auth::id()]);
            $auction->item()->create($this->itemFields($data))->updateImages($data['images'] ?? []);

            return $auction;
        });

        return redirect()->route('auctions.show', $auction)->withSuccess('Auction created!');
    }

    // US56: AuctionPolicy::update already checked that the user owns it and that it has no bids
    public function update(Request $request, Auction $auction): RedirectResponse
    {
        $item = $auction->item;
        $data = $request->validate([
            ...$this->auctionRules(),
            ...$this->imageRules(),
            'remove_images' => ['nullable', 'array', 'max:6'],
            // bail: a non-integer or out-of-range id never reaches the database query
            'remove_images.*' => ['bail', 'integer', 'min:1', 'max:2147483647', Rule::exists('image', 'id')->where('id_item', $item->id)],
        ], [
            'remove_images.*' => 'Only the photos of this auction can be removed. Reload the page and try again.',
        ]);

        $newFiles = $data['images'] ?? [];

        DB::transaction(function () use ($auction, $item, $data, $newFiles) {
            // the item row is locked, so two edits at the same time cannot pass the 6-photo limit together
            $item->newQuery()->lockForUpdate()->findOrFail($item->id);
            $removed = $item->images()->whereKey($data['remove_images'] ?? [])->get();
            if ($item->images()->count() - $removed->count() + count($newFiles) > 6) {
                throw ValidationException::withMessages(['images' => 'An auction can have at most 6 photos.']);
            }

            $auction->update($this->auctionFields($data));
            $item->update($this->itemFields($data));
            $item->updateImages($newFiles, $removed);
        });

        // drafts have no public page yet, so the owner stays on the edit page
        return redirect()->route($auction->isPublic() ? 'auctions.show' : 'auctions.edit', $auction)->withSuccess('Auction updated!');
    }

    // US58 / R212: the owner switches between draft and active; the restrict_auction_change trigger refuses draft once there are bids (BR06)
    public function updateStatus(Request $request, Auction $auction): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'draft'])]]);

        $previousStatus = $auction->status;
        $fallback = fn (string $status): string => route(
            in_array($status, Auction::PUBLIC_STATUSES, true) ? 'auctions.show' : 'auctions.edit',
            $auction
        );

        if ($data['status'] === 'active' && $auction->end_date->lte(now())) {
            return back(fallback: $fallback($previousStatus))->withErrors(['status' => 'This auction has already passed its end date. Change the end date before publishing it.']);
        }

        try {
            $auction->status = $data['status'];
            $auction->save();
        } catch (QueryException $e) {
            $error = $this->ruleViolation($e);
            if ($error === null) {
                throw $e;
            }

            return back(fallback: $fallback($previousStatus))->withErrors(['status' => $error]);
        }

        return back(fallback: $fallback($auction->status))->withSuccess($data['status'] === 'active' ? 'Auction published.' : 'Auction moved to draft.');
    }

    public function destroy(Auction $auction) : RedirectResponse
    {
        $paths = $auction->item?->images()->where('path', 'like', 'auction/%')->pluck('path')->all() ?? [];

        // US51: the trigger notify_followed_deleted notifies the non-blocked followers; the same ones get the push.
        // The auction row is locked, so nobody can start following it between this read and the delete.
        $followers = DB::transaction(function () use ($auction) {
            $auction->newQuery()->lockForUpdate()->findOrFail($auction->id);
            $followers = $auction->followers()->where('is_blocked', false)->pluck('users.id');
            $auction->delete();

            return $followers;
        });

        // the delete is committed: a failed push or file removal is reported, never shown as an error page
        $followers->each(fn (int $userId) => rescue(fn () => FollowedAuctionDeletedNotification::dispatch($userId)));
        rescue(fn () => Storage::disk('public')->delete($paths));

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

    // Photos sent with the create and edit forms
    private function imageRules(): array
    {
        return [
            'images' => ['nullable', 'array', 'max:6', function (string $attribute, mixed $files, Closure $fail): void {
                // the 'array' rule above reports anything else
                if (is_array($files) && array_sum(array_map(fn (mixed $file) => $file instanceof UploadedFile ? $file->getSize() : 0, $files)) > 6 * 1024 * 1024) {
                    $fail('The images must be no larger than 6 MB in total.');
                }
            }],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,gif', 'max:2048'],
        ];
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
            'buy_now_price'    => ['nullable', 'numeric', 'decimal:0,2', 'gt:start_price', 'gte:reserve_price', 'max:9999999999.99'],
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
