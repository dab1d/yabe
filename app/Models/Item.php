<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Item leiloado (tabela item): cada auction tem exatamente um.
class Item extends Model
{
    // Values of the ItemCondition enum in database/schema.sql.
    public const CONDITIONS = ['new', 'used', 'refurbished'];

    protected $table = 'item';

    public $timestamps = false;

    protected $fillable = ['name', 'description', 'condition', 'id_auction', 'id_category'];

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class, 'id_auction');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'id_category');
    }

    public function images(): HasMany
    {
        return $this->hasMany(Image::class, 'id_item')->orderBy('id');
    }
}
