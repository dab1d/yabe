<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * R201 — Home page with the public auction listing and keyword search (US37).
     */
    public function index(Request $request): View
    {
        // Non-string input (e.g. ?q[]=x) is ignored instead of redirecting, so the page always answers 200.
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';
        $q = $q === '' ? null : mb_substr($q, 0, 255);

        $auctions = Auction::query()
            // Same public visibility as the home page: drafts, stopped and ended auctions stay hidden.
            ->where('auction.status', 'active')
            ->when($q !== null, function ($query) use ($q) {
                $query
                    ->whereRaw("auction.tsvectors @@ websearch_to_tsquery('english', ?)", [$q])
                    ->orderByRaw("ts_rank(auction.tsvectors, websearch_to_tsquery('english', ?)) DESC", [$q]);
            })
            ->orderBy('auction.end_date')
            ->orderBy('auction.id')
            ->get();

        return view('pages.home', [
            'auctions' => $auctions,
            'q' => $q,
        ]);
    }
}
