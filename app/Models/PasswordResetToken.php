<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PasswordResetToken extends Model
{
    protected $table = 'password_reset_token';

    public $timestamps = false;

    protected $fillable = ['token_hash', 'expires_at', 'used_at', 'id_user'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

}
