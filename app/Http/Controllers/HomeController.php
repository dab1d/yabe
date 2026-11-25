<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    // R201 — Home page with the public auction listing, keyword search (US37) and search by exact identifier (US13).
    public function index(Request $request): View
    {
        // Non-string input (e.g. ?q[]=x) is ignored instead of redirecting, so the page always answers 200.
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';
        $q = $q === '' ? null : mb_substr($q, 0, 255);

        $auctions = $q === null
            ? Auction::listed()->orderBy('end_date')->orderBy('id')->withImage()->get()
            : Auction::listed()->search($q)->withImage()->get();

        return view('pages.home', [
            'categories' => Category::orderBy('name')->get(),
            'auctions' => $auctions,
            'q' => $q,
            'exactMatch' => $auctions->firstWhere('exact_match'),
        ]);
    }
}
