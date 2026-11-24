<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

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

    public function auctions(): HasMany
    {
        return $this->hasMany(Auction::class, 'id_owner');
    }
}
