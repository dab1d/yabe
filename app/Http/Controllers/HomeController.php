<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class HomeController extends Controller
{
    // R201 — Home page with the public auction listing, keyword search (US37), search by exact identifier (US13) and filters (US16).
    public function index(Request $request): View
    {
        // Non-string input (e.g. ?q[]=x) is ignored instead of redirecting, so the page always answers 200.
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';
        $q = $q === '' ? null : mb_substr($q, 0, 255);

        // US16: an invalid filter is dropped and its message shown, so the page always answers 200 too.
        $validator = Validator::make($request->query(), $this->filterRules($request));
        $filters = Arr::only($validator->valid(), ['category', 'min_price', 'max_price', 'status']);

        $listing = Auction::filter($filters)->with('highestBid');
        $auctions = $q === null
            ? $listing->orderBy('end_date')->orderBy('id')->get()
            : $listing->search($q)->get();

        return view('pages.home', [
            'categories' => Category::orderBy('name')->get(),
            'statuses' => Auction::PUBLIC_STATUSES,
            'filters' => $filters,
            'auctions' => $auctions,
            'q' => $q,
            'exactMatch' => $auctions->firstWhere('exact_match'),
        ])->withErrors($validator);
    }

    private function filterRules(Request $request): array
    {
        $rules = [
            // integer and max are checked first, so a bad id never reaches the database
            'category' => ['nullable', 'bail', 'integer', 'min:1', 'max:2147483647', 'exists:category,id'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:' . implode(',', Auction::PUBLIC_STATUSES)],
        ];

        // max < min can only be checked when a min price was given
        if (is_numeric($request->query('min_price'))) {
            $rules['max_price'][] = 'gte:min_price';
        }

        return $rules;
    }
}
