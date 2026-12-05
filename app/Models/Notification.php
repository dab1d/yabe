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

    // Readable name of each NotificationType value in schema.sql.
    public const LABELS = [
        'newBid' => 'New bid',
        'auctionEnding' => 'Auction ending soon',
        'auctionEnded' => 'Auction ended',
        'auctionStopped' => 'Auction stopped',
        'auctionWon' => 'Auction won',
        'followedDeleted' => 'Followed auction removed',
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

    public function scopeUnread(Builder $query): void
    {
        $query->where('is_read', false);
    }

    // Same order as the (id_user, creation_date DESC) index; id breaks ties between equal dates.
    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('creation_date')->orderByDesc('id');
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

    // Link to the auction page, or null when it is gone or not public (same rule as AuctionController::ensurePublic).
    public function url(): ?string
    {
        $auction = $this->relatedAuction();

        return $auction && in_array($auction->status, ['active', 'ended'], true)
            ? route('auctions.show', $auction)
            : null;
    }
}
