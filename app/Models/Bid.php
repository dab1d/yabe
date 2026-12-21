<?php

namespace App\Models;

use App\Events\BidPlaced;
use App\Events\NewBidNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

class Bid extends Model
{
    protected $table = 'bid';

    // bid_date is set by the database
    public $timestamps = false;

    protected $fillable = ['amount', 'id_auction', 'id_bidder'];

    protected function casts(): array
    {
        return ['bid_date' => 'datetime'];
    }

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class, 'id_auction');
    }

    public function bidder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_bidder');
    }

    // US48: the notify_new_bid trigger already created the notifications; this only pushes the real-time signals.
    // A Reverb failure is reported and never undoes the bid, which is already saved.
    public function notifyRecipients(): void
    {
        try {
            BidPlaced::dispatch($this->id_auction);
        } catch (Throwable $e) {
            report($e);
        }

        Notification::query()
            ->whereIn('id', BidNotification::query()
                ->where('id_bid', $this->id)
                ->select('id_notification'))
            ->distinct()
            ->pluck('id_user')
            ->unique()
            ->each(function ($userId) {
                try {
                    NewBidNotification::dispatch((int) $userId);
                } catch (Throwable $e) {
                    report($e);
                }
            });
    }
}
