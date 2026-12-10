<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Subtype row of a notification about a bid.
class BidNotification extends Model
{
    protected $table = 'bid_notification';

    protected $fillable = [
        'id_notification',
        'id_bid',
    ];

    protected $primaryKey = 'id_notification';

    public $incrementing = false;

    public $timestamps = false;
}
