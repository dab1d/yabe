<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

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

    // Adds image_path (first image of the auction's item). Call after search(), which resets the columns.
    public function scopeWithImage(Builder $query): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select('auction.*');
        }

        $query->addSelect(['image_path' => DB::table('image')
            ->join('item', 'item.id', '=', 'image.id_item')
            ->whereColumn('item.id_auction', 'auction.id')
            ->orderBy('image.id')
            ->limit(1)
            ->select('image.path')]);
    }

    // US13: "#1" or "AUC-1" is always a search by code.
    private static function isExplicitCode(string $q): bool
    {
        return preg_match('/^(?:#|auc-?)\s*\d+$/i', $q) === 1;
    }

    // US13: the ID written in "#1", "AUC-1" or "1", or null when there is none or it's too big for the INTEGER column.
    private static function referenceId(string $q): ?int
    {
        $digits = preg_replace('/^(?:#|auc-?)\s*/i', '', $q);

        // (int) saturates, so a huge number fails this check instead of erroring in the database
        return ctype_digit($digits) && (int) $digits <= self::MAX_ID ? (int) $digits : null;
    }

    // US37 + US13: "#1"/"AUC-1" finds that code, a plain number tries the code first, anything else is a keyword search.
    public function scopeSearch(Builder $query, string $q): void
    {
        $id = self::referenceId($q);

        if (self::isExplicitCode($q) || ($id !== null && (clone $query)->whereKey($id)->exists())) {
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

    public function item(): HasOne
    {
        return $this->hasOne(Item::class, 'id_auction');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'id_auction');
    }

    public function highestBid(): HasOne
    {
        return $this->bids()->one()->ofMany('amount', 'max');
    }

    // BR04: the first bid needs the start price, later ones the highest bid plus the increment
    public function minimumBid(): float
    {
        return $this->highestBid
            ? $this->highestBid->amount + $this->min_increment
            : (float) $this->start_price;
    }
}
