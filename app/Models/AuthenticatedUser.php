<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthenticatedUser extends Model
{
    protected $table = 'authenticated_user';

    protected $primaryKey = 'id_user';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'id_user',
    ];

    protected function casts(): array
    {
        return [
            'credit_balance' => 'decimal:2',
            'reserved_balance' => 'decimal:2',
        ];
    }

    public function availableBalance(): float
    {
        return (float) $this->credit_balance - (float) $this->reserved_balance;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function deposit(string $amount): void
    {
        $this->getConnection()->statement(<<<'SQL'
            WITH new_transaction AS (
                INSERT INTO "transaction" (amount, id_user)
                VALUES (?, ?)
                RETURNING id
            )
            INSERT INTO deposit (id_transaction)
            SELECT id FROM new_transaction
            SQL, [$amount, $this->getKey()]);
    }
}
