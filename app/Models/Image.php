<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Image extends Model
{
    protected $table = 'image';

    public $timestamps = false;

    protected $fillable = ['path'];

    public function url(): string
    {
        return str_starts_with($this->path, 'auction/')
            ? Storage::disk('public')->url($this->path)
            : asset($this->path);
    }
}
