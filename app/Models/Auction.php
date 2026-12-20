<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Auction extends Model
{
    use HasFactory;

    // US13: biggest ID the database accepts; larger numbers can never be an auction.
    private const MAX_ID = 2147483647;

    protected $table = 'auction';
    public $timestamps = false;

    public const STATUSES = ['active', 'ended', 'draft', 'stopped'];

    // Draft and stopped auctions are never shown to the public.
    public const PUBLIC_STATUSES = ['active', 'ended'];

    // Same price the auction page shows: the highest bid, or the start price when there are no bids yet.
    private const CURRENT_PRICE = 'COALESCE((SELECT MAX(bid.amount) FROM bid WHERE bid.id_auction = auction.id), auction.start_price)';

    // US15 + US16: category, condition, price range and status filters.
    public function scopeFilter(Builder $query, array $filters): void
    {
        // plain comparison on auction.status, so the (status, end_date) index can be used
        $query->when($filters['status'] ?? null, fn ($q, $status) => $q->where('auction.status', $status))
            // category and condition both live on item, so one subquery applies them together
            ->when(
                ($filters['category'] ?? null) || ($filters['condition'] ?? null),
                fn ($q) => $q->whereHas('item', fn ($item) => $item
                    ->when($filters['category'] ?? null, fn ($i, $id) => $i->where('id_category', $id))
                    ->when($filters['condition'] ?? null, fn ($i, $condition) => $i->where('condition', $condition)))
            )
            // isset, not truthiness: a price of "0" is a real filter
            ->when(isset($filters['min_price']), fn ($q) => $q->whereRaw(self::CURRENT_PRICE . ' >= ?', [$filters['min_price']]))
            ->when(isset($filters['max_price']), fn ($q) => $q->whereRaw(self::CURRENT_PRICE . ' <= ?', [$filters['max_price']]));
    }

    // A sale is an ended auction with a winning bid.
    public function scopeSold(Builder $query): void
    {
        $query->where('status', 'ended')->whereNotNull('id_winning_bid');
    }

    // Whether anyone can open the auction page; stopped and other auctions answer 404.
    public function isPublic(): bool
    {
        return in_array($this->status, self::PUBLIC_STATUSES, true);
    }

    public function scopePublic(Builder $query): void
    {
        $query->whereIn('auction.status', self::PUBLIC_STATUSES);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('auction.status', 'active')
            ->whereRaw('auction.end_date > CURRENT_TIMESTAMP');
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

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_owner');
    }

    public function coverImageUrl(): ?string
    {
        return $this->item?->images->first()?->url();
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

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'end_date' => 'datetime',
        ];
    }

    public function item(): HasOne
    {
        return $this->hasOne(Item::class, 'id_auction');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'id_auction');
    }

    // Each user once, no matter how many bids they placed.
    public function bidders(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bid', 'id_auction', 'id_bidder')->distinct();
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'id_auction');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'id_auction');
    }

    public function notifications(): HasManyThrough
    {
        return $this->hasManyThrough(
            Notification::class,
            AuctionNotification::class,
            'id_auction',
            'id',
            'id',
            'id_notification'
        );
    }

    public function highestBid(): HasOne
    {
        return $this->bids()->one()->ofMany('amount', 'max');
    }

    public static function closeExpired(): int
    {
        return static::query()
            ->where('status', 'active')
            ->whereRaw('end_date <= CURRENT_TIMESTAMP')
            ->update(['status' => 'ended']);
    }

    // US49: getting close to the end changes no row, so no trigger can create these; the scheduler does.
    public static function notifyEnding(): int
    {
        $created = 0;

        static::active()
            ->where('end_date', '<=', now()->addHours(config('auctions.ending_notice_hours')))
            ->with([
                'owner',
                'bidders',
                'notifications' => fn ($query) => $query->where('notification.type', 'auctionEnding'),
            ])
            ->eachById(function (self $auction) use (&$created): void {
                $created += $auction->notifyEndingRecipients();
            });

        return $created;
    }

    // Same recipients as notification_recipients() in schema.sql, minus the ones already notified.
    private function notifyEndingRecipients(): int
    {
        $recipients = $this->bidders->merge([$this->owner])
            ->where('is_blocked', false)
            ->whereNotIn('id', $this->notifications->pluck('id_user'));

        // both rows in one transaction: the generalization trigger checks at commit
        $recipients->each(fn (User $user) => $this->getConnection()->transaction(function () use ($user): void {
            $notification = Notification::create([
                'message' => ($user->id === $this->id_owner ? 'Your' : 'The')." auction {$this->title} is ending soon.",
                'type' => 'auctionEnding',
                'id_user' => $user->id,
            ]);
            AuctionNotification::create([
                'id_notification' => $notification->id,
                'id_auction' => $this->id,
            ]);
        }));

        return $recipients->count();
    }

    public function stop(): bool
    {
        $stopped = $this->newQuery()
            ->whereKey($this->getKey())
            ->where('status', 'active')
            ->update(['status' => 'stopped']) === 1;

        if ($stopped) {
            $this->status = 'stopped';
        }

        return $stopped;
    }

    // Same rule as CURRENT_PRICE: the highest bid, or the start price when there are no bids yet.
    public function currentPrice(): float
    {
        return (float) ($this->highestBid?->amount ?? $this->start_price);
    }

    // BR04: the first bid needs the start price, later ones the highest bid plus the increment
    public function minimumBid(): float
    {
        return $this->highestBid
            ? $this->highestBid->amount + $this->min_increment
            : (float) $this->start_price;
    }
}
