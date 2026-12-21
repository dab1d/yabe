<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $table = 'report';

    public $timestamps = false;

    public const STATUSES = ['pending', 'resolved', 'dismissed'];

    protected $fillable = [
        'reason',
        'status',
        'id_author',
        'id_auction',
        'id_admin',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_author');
    }

    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class, 'id_auction');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_admin');
    }

    // US61: only pending reports can be reviewed; the WHERE keeps two admins from reviewing the same one
    public function review(string $status, int $adminId): bool
    {
        $reviewed = $this->newQuery()
            ->whereKey($this->getKey())
            ->where('status', 'pending')
            ->update(['status' => $status, 'id_admin' => $adminId]) === 1;

        if ($reviewed) {
            $this->status = $status;
            $this->id_admin = $adminId;
        }

        return $reviewed;
    }
}
