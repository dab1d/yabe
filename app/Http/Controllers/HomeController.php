<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string'],
        ]);
        $q = $validated['q'] ?? null;

        $auctions = Auction::query()
            ->where('status', 'active')
            ->when($q !== null, function ($query) use ($q) {
                $query
                    ->whereRaw("tsvectors @@ plainto_tsquery('english', ?)", [$q])
                    ->orderByRaw("ts_rank(tsvectors, plainto_tsquery('english', ?)) DESC", [$q]);
            }, function ($query) {
                $query->orderBy('end_date');
            })
            ->get();

        return view('pages.home', [
            'auctions' => $auctions,
            'q' => $q,
        ]);
    }
}
