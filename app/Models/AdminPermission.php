<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminPermission extends Model
{
    protected $table = 'admin_permission';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'id_admin',
        'permission',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_user');
    }
}
