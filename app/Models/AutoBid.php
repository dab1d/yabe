<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Only the table mapping; the auto-bidding feature itself is US47.
class AutoBid extends Model
{
    protected $table = 'auto_bid';

    public $timestamps = false;

    protected $fillable = ['max_amount', 'is_active', 'id_user', 'id_auction'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
