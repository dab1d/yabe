<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
