<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Auction extends Model
{
    use HasFactory;

    // US13: biggest ID the database accepts; larger numbers can never be an auction.
    private const MAX_ID = 2147483647;

    protected $table = 'auction';
    public $timestamps = false;

    // Only active auctions are listed and searched; ended ones stay reachable by URL (AuctionController::ensurePublic).
    public function scopeListed(Builder $query): void
    {
        $query->where('auction.status', 'active');
    }

    // US37 + US13: "#1"/"AUC-1" finds that code, a plain number tries the code first, anything else is a keyword search.
    public function scopeSearch(Builder $query, string $q): void
    {
        $isCode = (bool) preg_match('/^(?:#|auc-?)\s*(\d+)$/i', $q, $matches);
        $digits = $isCode ? $matches[1] : (ctype_digit($q) ? $q : null);
        // (int) saturates, so a number too big for the INTEGER column fails this check instead of erroring
        $id = $digits !== null && (int) $digits <= self::MAX_ID ? (int) $digits : null;

        if ($isCode || ($id !== null && (clone $query)->whereKey($id)->exists())) {
            $id === null
                ? $query->whereRaw('FALSE')
                : $query->whereKey($id)->select('auction.*')->selectRaw('TRUE AS exact_match');
            return;
        }

        // Keyword search, but an auction whose title or item name equals the search comes first.
        $phrase = trim(preg_replace('/^"(.*)"$/s', '$1', $q));

        $query->select('auction.*')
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
            ->orderBy('auction.id');
    }

    protected $fillable = [
        'title',
        'description',
        'end_date',
        'start_price',
        'min_increment',
        'reserve_price',
        'buy_now_price',
        'id_owner'
    ];
}
