<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $table = 'category';

    public $timestamps = false;

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'id_category');
    }
}
