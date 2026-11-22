<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    // US13: biggest ID the database accepts; larger numbers can never be an auction.
    private const MAX_AUCTION_ID = 2147483647;

    // R201 — Home page with the public auction listing, keyword search (US37) and search by exact identifier (US13).    
    public function index(Request $request): View
    {
        // Non-string input (e.g. ?q[]=x) is ignored instead of redirecting, so the page always answers 200.
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';
        $q = $q === '' ? null : mb_substr($q, 0, 255);

        if ($q === null) {
            $auctions = $this->visibleAuctions()
                ->orderBy('auction.end_date')
                ->orderBy('auction.id')
                ->get();
            $exactMatch = null;
        } else {
            [$auctions, $exactMatch] = $this->search($q);
        }

        return view('pages.home', [
            'auctions' => $auctions,
            'q' => $q,
            'exactMatch' => $exactMatch,
        ]);
    }

    // Decides if the search is by code (#1), by number or by keywords, and returns the auctions and the exact match.
    private function search(string $q): array
    {
        // US13: "#1" or "AUC-1" only looks for the auction with that code.
        if (preg_match('/^(?:#|auc-?)\s*(\d+)$/i', $q, $matches)) {
            return $this->byReferenceCode($matches[1]);
        }

        // US13: a plain number tries the code first; if it doesn't exist, it searches by keywords (e.g. "3070").
        if (ctype_digit($q)) {
            [$auctions, $exactMatch] = $this->byReferenceCode($q);

            if ($exactMatch !== null) {
                return [$auctions, $exactMatch];
            }
        }

        // Keyword search, but an auction whose title or item name equals the search comes first.
        $phrase = trim(preg_replace('/^"(.*)"$/s', '$1', $q));

        $auctions = $this->visibleAuctions()
            ->select('auction.*')
            ->selectRaw(
                '(LOWER(auction.title) = LOWER(?) OR EXISTS (
                    SELECT 1 FROM item WHERE item.id_auction = auction.id AND LOWER(item.name) = LOWER(?)
                )) AS exact_match',
                [$phrase, $phrase]
            )
            ->whereRaw("auction.tsvectors @@ websearch_to_tsquery('english', ?)", [$q])
            ->orderByRaw('exact_match DESC')
            ->orderByRaw("ts_rank(auction.tsvectors, websearch_to_tsquery('english', ?)) DESC", [$q])
            ->orderBy('auction.end_date')
            ->orderBy('auction.id')
            ->get();

        return [$auctions, $auctions->first(fn (Auction $auction) => $auction->exact_match)];
    }

    // Finds the auction by its code (ID) and marks it as the exact match.
    private function byReferenceCode(string $digits): array
    {
        $auction = null;

        // US13: numbers that are too big are skipped so the database doesn't throw an error.
        if (strlen(ltrim($digits, '0')) <= 10 && (int) $digits <= self::MAX_AUCTION_ID) {
            $auction = $this->visibleAuctions()->find((int) $digits);
        }

        if ($auction === null) {
            return [new Collection(), null];
        }

        $auction->exact_match = true;

        return [new Collection([$auction]), $auction];
    }

    // US13: only active auctions are public; this rule is shared by the listing and every search.
    private function visibleAuctions(): Builder
    {
        return Auction::query()->where('auction.status', 'active');
    }
}
