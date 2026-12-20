<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Subtype row of a notification about an auction.
class AuctionNotification extends Model
{
    protected $table = 'auction_notification';

    protected $primaryKey = 'id_notification';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['id_notification', 'id_auction'];
}
