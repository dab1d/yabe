<?php

namespace App\Http\Controllers;

use App\Support\AuctionSearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    // R201 — Home page with the public auction listing, keyword search (US37), search by exact identifier (US13) and filters (US16).
    public function index(Request $request): View
    {
        $search = AuctionSearch::run($request);

        return view('pages.home', [
            'filters' => $search->filters,
            'auctions' => $search->auctions,
            'q' => $search->keywords,
            'exactMatch' => $search->exactMatch(),
        ])->withErrors($search->validator);
    }
}
