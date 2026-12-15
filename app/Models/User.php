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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\FileController;

class User extends Authenticatable
{
    // Laravel's Notifiable was removed: it defines notifications() for its own table, which this schema doesn't have.
    use HasFactory;

    public const DELETED_NAME = 'Deleted user';

    private const ANONYMIZED_EMAIL_PREFIX = 'deleted_';
    // marks deleted accounts; accountRules() rejects it, so no real account can have it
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

    public function avatarUrl(): string
    {
        return $this->profile_picture
               ? Storage::url($this->profile_picture)
               : asset('images/default-avatar.jpg');
    }
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function authenticatedUser(): HasOne
    {
        return $this->hasOne(AuthenticatedUser::class, 'id_user');
    }

    // BR.101: members are authenticated_user rows; admins aren't, so they can't sell or bid
    public function isMember(): bool
    {
        return $this->authenticatedUser()->exists();
    }

    public function isAnonymized(): bool
    {
        return str_ends_with($this->email, self::ANONYMIZED_EMAIL_SUFFIX);
    }

    public function scopeNotAnonymized(Builder $query): Builder
    {
        return $query->where('users.email', 'not like', '%'.self::ANONYMIZED_EMAIL_SUFFIX);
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

    public static function createMember(array $attributes): ?self
    {
        return self::createWith('authenticatedUser', $attributes);
    }

    // US24 / TRAN05: users + admin rows in one transaction (the generalization trigger checks at commit).
    // Returns null when the e-mail is already taken.
    public static function createAdmin(array $attributes): ?self
    {
        return self::createWith('admin', $attributes);
    }

    private static function createWith(string $relation, array $attributes): ?self
    {
        try {
            return DB::transaction(function () use ($relation, $attributes): self {
                $user = self::create($attributes);
                $user->{$relation}()->create();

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
    public function hasActiveAuctions(): bool
    {
        return $this->auctions()->where('status', 'active')->exists();
    }

    public function isLeadingActiveAuction(): bool
    {
        return Auction::where('status', 'active')
            ->whereHas('highestBid', fn ($bid) => $bid->where('id_bidder', $this->id))
            ->exists();
    }

    // US04 / BR09 (TRAN02): preserves shared history and rejects already-anonymized users atomically.
    public function anonymize(): bool
    {
        $id = $this->getKey();
        $attributes = [
            'name' => self::DELETED_NAME,
            'email' => self::anonymizedEmail($id),
            'password_hash' => Hash::make(Str::random(64)),
            'google_id' => null,
            'profile_picture' => null,
            'is_blocked' => true,
        ];

        $anonymized = $this->getConnection()->transaction(function () use ($id, $attributes): bool {
            $balance = $this->authenticatedUser()->lock('FOR NO KEY UPDATE')->first();
            if ($balance && (float) $balance->reserved_balance > 0) {
                return false;
            }

            if ($this->hasActiveAuctions() || $this->isLeadingActiveAuction()) {
                return false;
            }

            $updated = static::query()
                ->whereKey($id)
                ->notAnonymized()
                ->update($attributes);

            if ($updated !== 1) {
                return false;
            }

            // ON DELETE CASCADE doesn't cover these: the authenticated_user row is kept
            $this->autoBids()->delete();
            $this->followedAuctions()->detach();
            PasswordResetToken::where('id_user', $this->id)->delete();
            $this->authenticatedUser()->update(['credit_balance' => 0]);
            $this->notifications()->delete(); // bid_notification / auction_notification rows cascade
            return true;
        }, 3);

        if ($anonymized) {
            if($this->profile_picture) Storage::disk('public')->delete($this->profile_picture);

            $this->forceFill($attributes)->syncOriginal();
        }

        return $anonymized;
    }

    // US18: empty for a deleted account, which keeps a random password that nobody knows
    public function signInMethods(): array
    {
        if ($this->isAnonymized()) {
            return [];
        }

        return array_filter([
            $this->password_hash !== null ? 'Password' : null,
            $this->google_id !== null ? 'Google' : null,
        ]);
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

    public static function passwordRules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            Password::min(8)->mixedCase()->numbers()->max(72),
            'confirmed',
        ];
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
                'doesnt_end_with:'.self::ANONYMIZED_EMAIL_SUFFIX,
                Rule::unique('users', 'email')->ignore($user),
            ],
            'password' => self::passwordRules($user === null),
        ];
    }
}
