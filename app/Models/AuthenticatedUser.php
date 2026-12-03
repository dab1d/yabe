<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuthenticatedUser extends Model
{
    protected $table = 'authenticated_user';

    protected $primaryKey = 'id_user';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'id_user',
    ];

    protected function casts(): array
    {
        return [
            'credit_balance' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function auctions(): HasMany
    {
        return $this->hasMany(Auction::class, 'id_owner', 'id_user');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'id_bidder', 'id_user');
    }
}
