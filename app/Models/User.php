<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class User extends Authenticatable
{
    // Laravel's Notifiable was removed: it defines notifications() for its own table, which this schema doesn't have.
    use HasFactory;

    public const DELETED_NAME = 'Deleted user';

    private const ANONYMIZED_EMAIL_PREFIX = 'deleted_';
    private const ANONYMIZED_EMAIL_SUFFIX = '@deleted.invalid';

    protected $table = 'users';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'email',
        'password_hash',
        'google_id',
        'profile_picture',
        'is_blocked',
        'created_at',
    ];

    protected $hidden = [
        'password_hash',
        'google_id',
    ];

    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'is_blocked' => 'boolean',
            'created_at' => 'date',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function authenticatedUser(): HasOne
    {
        return $this->hasOne(AuthenticatedUser::class, 'id_user');
    }

    public static function createMember(array $attributes): ?self
    {
        try {
            return DB::transaction(function () use ($attributes): self {
                $user = self::create($attributes);
                $user->authenticatedUser()->create();

                return $user;
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23505') {
                throw $exception;
            }

            return null;
        }
    }

    // BR.101: members are authenticated_user rows; admins aren't, so they can't sell or bid
    public function isMember(): bool
    {
        return $this->authenticatedUser()->exists();
    }

    public function isAnonymized(): bool
    {
        return $this->email === self::anonymizedEmail($this->id);
    }

    public function scopeNotAnonymized(Builder $query): Builder
    {
        return $query->whereRaw(
            'users.email <> CONCAT(CAST(? AS TEXT), users.id, CAST(? AS TEXT))',
            [self::ANONYMIZED_EMAIL_PREFIX, self::ANONYMIZED_EMAIL_SUFFIX]
        );
    }

    private static function anonymizedEmail(int $userId): string
    {
        return self::ANONYMIZED_EMAIL_PREFIX.$userId.self::ANONYMIZED_EMAIL_SUFFIX;
    }

    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class, 'id_user');
    }

    // M05: admins are rows in the admin table
    public function isAdmin(): bool
    {
        return $this->admin()->exists();
    }

    // US24 / TRAN05: users + admin rows in one transaction (the generalization trigger checks at commit).
    // Returns null when the e-mail is already taken.
    public static function createAdmin(array $attributes): ?self
    {
        try {
            return DB::transaction(function () use ($attributes): self {
                $user = self::create($attributes);
                $user->admin()->create();

                return $user;
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23505') {
                throw $exception;
            }

            return null;
        }
    }

    public function auctions(): HasMany
    {
        return $this->hasMany(Auction::class, 'id_owner');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'id_bidder');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'id_user');
    }

    public function autoBids(): HasMany
    {
        return $this->hasMany(AutoBid::class, 'id_user');
    }

    public function followedAuctions(): BelongsToMany
    {
        return $this->belongsToMany(Auction::class, 'follow_auction', 'id_user', 'id_auction');
    }

    // The balance must still cover the bid when the auction ends (BR07)
    private function leadsActiveAuction(): bool
    {
        return Auction::where('status', 'active')
            ->whereHas('highestBid', fn ($bid) => $bid->where('id_bidder', $this->id))
            ->exists();
    }

    // US04 / BR09 (TRAN02): anonymizes instead of deleting, so bids, auctions, reviews, reports and
    // transactions keep their history under DELETED_NAME. False while the user owns or leads an active auction.
    public function anonymize(): bool
    {
        $connection = $this->getConnection();

        return $connection->transaction(function () use ($connection): bool {
            // PostgreSQL rejects this inside a nested transaction, which is how the tests run
            if ($connection->transactionLevel() === 1) {
                $connection->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }

            $this->refresh();
            if ($this->isAnonymized()) {
                return true;
            }

            if ($this->auctions()->where('status', 'active')->exists() || $this->leadsActiveAuction()) {
                return false;
            }

            // ON DELETE CASCADE doesn't cover these: the authenticated_user row is kept
            $this->autoBids()->delete();
            $this->followedAuctions()->detach();
            PasswordResetToken::where('id_user', $this->id)->delete();
            $this->authenticatedUser()->update(['credit_balance' => 0]);
            $this->notifications()->delete(); // bid_notification / auction_notification rows cascade

            $this->update([
                'name' => self::DELETED_NAME,
                'email' => self::anonymizedEmail($this->id), // email is NOT NULL UNIQUE
                'password_hash' => Str::random(64), // nobody can log in, and AuthenticateSession ends the other sessions
                'google_id' => null,
                'profile_picture' => null, // once avatar upload (#6) exists, also delete the file from disk
                'is_blocked' => true,
            ]);

            return true;
        }, 3); // REPEATABLE READ can fail on a concurrent update: retry
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'id_author');
    }

    public function reviewStats(): array
    {
        $row = DB::table('review')
            ->join('auction', 'auction.id', '=', 'review.id_auction')
            ->where('auction.id_owner', $this->id)
            ->selectRaw('AVG(review.rating) AS avg_rating, COUNT(*) AS total')
            ->first();

        return [
            'rating' => $row->avg_rating !== null ? round((float) $row->avg_rating, 1) : null,
            'count' => (int) $row->total,
        ];
    }

    public static function normalizeEmail(mixed $email): mixed
    {
        return is_string($email) ? strtolower($email) : $email;
    }

    public static function accountRules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:250'],
            'email' => [
                'bail',
                'required',
                'string',
                'email',
                'max:250',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'password' => [
                $user ? 'nullable' : 'required',
                'string',
                'min:4',
                'confirmed',
            ],
        ];
    }
}
