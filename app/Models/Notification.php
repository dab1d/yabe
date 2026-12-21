<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

// A notification is either about a bid (bid_notification, type newBid) or about an auction (auction_notification).
class Notification extends Model
{
    use HasFactory;

    public const PROFILE_PREVIEW_LIMIT = 3;

    // Readable name of each NotificationType value in schema.sql.
    public const LABELS = [
        'newBid' => 'New bid',
        'auctionEnding' => 'Auction ending soon',
        'auctionEnded' => 'Auction ended',
        'auctionStopped' => 'Auction stopped',
        'auctionWon' => 'Auction won',
        'followedDeleted' => 'Followed auction removed',
    ];

    // US63: how long a notification type can be snoozed, in hours.
    public const SNOOZE_OPTIONS = [
        1 => '1 hour',
        24 => '1 day',
        168 => '1 week',
    ];

    protected $table = 'notification';

    // creation_date is set by the database
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'creation_date' => 'datetime',
            'snoozed_until' => 'datetime',
            'is_read' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    // Set for newBid notifications.
    public function bid(): HasOneThrough
    {
        return $this->hasOneThrough(Bid::class, BidNotification::class, 'id_notification', 'id', 'id', 'id_bid');
    }

    // Set for the other types; null once the auction is deleted (ON DELETE SET NULL).
    public function auction(): HasOneThrough
    {
        return $this->hasOneThrough(Auction::class, AuctionNotification::class, 'id_notification', 'id', 'id', 'id_auction');
    }

    // Same order as the (id_user, creation_date DESC) index; id breaks ties between equal dates.
    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('creation_date')->orderByDesc('id');
    }

    // US63: a snoozed notification stays hidden (list, badge, profile) until snoozed_until passes.
    public function scopeNotSnoozed(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('snoozed_until')->orWhereRaw('snoozed_until <= CURRENT_TIMESTAMP'));
    }

    public function scopeSnoozed(Builder $query): void
    {
        $query->whereRaw('snoozed_until > CURRENT_TIMESTAMP');
    }

    public function scopeWithAuctionRelations(Builder $query): void
    {
        $query->with(['auction', 'bid.auction']);
    }

    public function label(): string
    {
        return self::LABELS[$this->type] ?? $this->type;
    }

    // The auction the notification is about, directly or through its bid.
    public function relatedAuction(): ?Auction
    {
        return $this->auction ?? $this->bid?->auction;
    }
}
