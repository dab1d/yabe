<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Auction extends Model
{
    protected $table = 'auction';
    public $timestamps = false;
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
}
