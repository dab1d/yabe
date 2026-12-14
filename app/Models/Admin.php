<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Admin extends Model
{
    public const PERMISSIONS = [
        'manageUsers' => 'Manage users',
        'manageAuctions' => 'Manage auctions',
        'manageAdmins' => 'Manage administrators',
    ];

    protected $table = 'admin';

    protected $primaryKey = 'id_user';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'id_user',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(AdminPermission::class, 'id_admin', 'id_user');
    }
}
