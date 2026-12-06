<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class User extends Authenticatable
{
    // Laravel's Notifiable was removed: it defines notifications() for its own table, which this schema doesn't have.
    use HasFactory;

    protected $table = 'users';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'email',
        'password_hash',
        'google_id',
        'profile_picture',
        'is_blocked',
        'created_at',
    ];

    protected $hidden = [
        'password_hash',
        'google_id',
    ];

    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'is_blocked' => 'boolean',
            'created_at' => 'date',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function authenticatedUser(): HasOne
    {
        return $this->hasOne(AuthenticatedUser::class, 'id_user');
    }

    // BR.101: members are authenticated_user rows; admins aren't, so they can't sell or bid
    public function isMember(): bool
    {
        return $this->authenticatedUser()->exists();
    }

    public function auctions(): HasMany
    {
        return $this->hasMany(Auction::class, 'id_owner');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'id_bidder');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'id_user');
    }

    public function followedAuctions(): BelongsToMany
    {
        return $this->belongsToMany(Auction::class, 'follow_auction', 'id_user', 'id_auction');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'id_author');
    }

    public function reviewStats(): array
    {
        $row = DB::table('review')
            ->join('auction', 'auction.id', '=', 'review.id_auction')
            ->where('auction.id_owner', $this->id)
            ->selectRaw('AVG(review.rating) AS avg_rating, COUNT(*) AS total')
            ->first();

        return [
            'rating' => $row->avg_rating !== null ? round((float) $row->avg_rating, 1) : null,
            'count' => (int) $row->total,
        ];
    }

    public static function normalizeEmail(mixed $email): mixed
    {
        return is_string($email) ? strtolower($email) : $email;
    }

    public static function accountRules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:250'],
            'email' => [
                'bail',
                'required',
                'string',
                'email',
                'max:250',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'password' => [
                $user ? 'nullable' : 'required',
                'string',
                'min:4',
                'confirmed',
            ],
        ];
    }
}
