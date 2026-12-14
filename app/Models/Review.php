<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $table = 'review';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'id_author',
        'rating',
        'comment',
    ];
}
