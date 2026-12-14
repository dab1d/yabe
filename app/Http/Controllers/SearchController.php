<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Category;
use App\Models\Item;
use App\Support\AuctionSearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    // Advanced search page: keyword search combined with category, condition, price and status filters (US15, US16, US37).
    public function index(Request $request): View
    {
        $search = AuctionSearch::run($request);

        return view('pages.advanced-search', [
            'categories' => Category::orderBy('name')->get(),
            'conditions' => Item::CONDITIONS,
            'statuses' => Auction::PUBLIC_STATUSES,
            'filters' => $search->filters,
            'auctions' => $search->auctions,
            'q' => $search->keywords,
            'exactMatch' => $search->exactMatch(),
        ])->withErrors($search->validator);
    }
}
