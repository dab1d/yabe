<?php

namespace App\Http\Controllers\Admin;

use App\Events\AuctionStoppedNotification;
use App\Http\Controllers\Controller;
use App\Models\Auction;
use App\Models\Category;
use App\Models\Notification;
use App\Support\AuctionSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

// US59: admins see every auction, in any status (R512)
class AdminAuctionController extends Controller
{
    // US60: stop only active auctions and notify the owner and bidders (R513).
    public function stop(Auction $auction): RedirectResponse
    {
        if (! $auction->stop()) {
            return back(fallback: route('admin.auctions.index'))->withErrors([
                'auction' => 'Only active auctions can be stopped.',
            ]);
        }

        $auction->notifications()
            ->where('notification.type', 'auctionStopped')
            ->get()
            ->each(fn (Notification $notification) => AuctionStoppedNotification::dispatch((int) $notification->id_user));

        return back(fallback: route('admin.auctions.index'))->withSuccess('Auction stopped.');
    }

    public function index(Request $request): View
    {
        $validator = Validator::make($request->query(), [
            ...Arr::only(AuctionSearch::rules($request, Auction::STATUSES), ['category', 'status']),
            // the regex rejects text the database can't read (broken UTF-8 or null bytes)
            'q' => ['bail', 'nullable', 'string', 'max:255', 'regex:/^[^\x00]*$/u'],
        ]);
        // like the public search, invalid filters are dropped instead of redirecting
        $filters = Arr::only($validator->valid(), ['q', 'category', 'status']);

        $auctions = Auction::filter($filters)
            ->when(isset($filters['q']), fn ($query) => $query->search($filters['q']))
            ->with(['owner', 'item.category', 'highestBid'])
            ->withCount('bids')
            ->latest('start_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.auctions.index', [
            'auctions' => $auctions,
            'categories' => Category::orderBy('name')->get(),
            'filters' => $filters,
        ])->withErrors($validator);
    }
}
