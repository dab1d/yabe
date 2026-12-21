<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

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

    // US39 / US56: uploads the new photos and drops the removed ones in one transaction.
    // The disk follows the database: a new file is deleted if the transaction rolls back,
    // and the removed files are deleted only once it commits (seeded photos in public/ are left alone).
    // It joins the caller's transaction, so the callbacks follow the outermost one, and opens its own only when there is none.
    public function updateImages(array $files, Collection $removed = new Collection): void
    {
        $connection = $this->getConnection();
        $work = function () use ($connection, $files, $removed): void {
            $this->images()->whereKey($removed->modelKeys())->delete();

            foreach ($files as $file) {
                /** @var UploadedFile $file */
                $path = $file->store('auction', 'public');
                if ($path === false) {
                    throw ValidationException::withMessages(['images' => 'The images could not be saved.']);
                }
                $connection->afterRollBack(fn () => Storage::disk('public')->delete($path));
                // one by one, so the ids keep the upload order (the first photo is the cover)
                $this->images()->create(['path' => $path]);
            }

            $uploaded = $removed->pluck('path')->filter(fn (string $path) => str_starts_with($path, 'auction/'))->all();
            $connection->afterCommit(fn () => Storage::disk('public')->delete($uploaded));
        };

        $connection->transactionLevel() > 0 ? $work() : $connection->transaction($work);
    }
}
