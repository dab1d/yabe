<?php

namespace App\Models;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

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

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function avatarUrl(): string
    {
        $path = $this->profile_picture;
        if (! $path) {
            return asset('images/default-avatar.jpg');
        }

        return str_starts_with($path, 'profile/')
            ? Storage::disk('public')->url($path)
            : asset($path);
    }

    public function avatarDirectory(): string
    {
        return 'profile/'.$this->getKey();
    }

    public function replaceProfilePicture(string $path): ?string
    {
        $connection = $this->getConnection();
        $previous = $connection->transaction(function () use ($path): ?string {
            $current = $this->newQuery()->lockForUpdate()->findOrFail($this->getKey());
            if ($current->is_blocked || $current->isAnonymized()) {
                throw new AuthorizationException;
            }

            $previous = $current->profile_picture;
            if (! $current->update(['profile_picture' => $path])) {
                throw new RuntimeException('The profile picture could not be updated.');
            }

            return $previous;
        });

        if ($previous !== $path) {
            $connection->afterCommit(fn () => $this->deleteStoredAvatar($previous));
            $connection->afterRollBack(fn () => $this->deleteStoredAvatar($path));
        }

        return $previous;
    }

    public function deleteStoredAvatar(?string $path): void
    {
        if ($path !== null && dirname($path) === $this->avatarDirectory()
            && preg_match('/^[a-zA-Z0-9]+\.(?:jpg|jpeg|png|webp)$/', basename($path))) {
            // Report storage failures while keeping the database result intact.
            rescue(fn () => Storage::disk('public')->delete($path));
        }
    }

    public function authenticatedUser(): HasOne
    {
        return $this->hasOne(AuthenticatedUser::class, 'id_user');
    }

    // users + authenticated_user rows in one transaction (the generalization trigger checks at commit).
    // Returns null when the e-mail is already taken (23505).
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

    public function adminPermissions(): HasMany
    {
        return $this->hasMany(AdminPermission::class, 'id_admin', 'id');
    }

    public function hasAdminPermission(string $permission): bool
    {
        return $this->isAdmin() && $this->adminPermissions()->where('permission', $permission)->exists();
    }

    // US24 / TRAN05: users + admin rows in one transaction (the generalization trigger checks at commit).
    // Returns null when the e-mail is already taken.
    public static function createAdmin(array $attributes, array $permissions = []): ?self
    {
        try {
            return DB::transaction(function () use ($attributes, $permissions): self {
                $user = self::create($attributes);
                $user->admin()->create();

                if ($permissions !== []) {
                    $user->adminPermissions()->createMany(
                        array_map(fn (string $permission) => ['permission' => $permission], $permissions)
                    );
                }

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

        $previousAvatar = null;
        $anonymized = $this->getConnection()->transaction(function () use ($id, $attributes, &$previousAvatar): bool {
            $balance = $this->authenticatedUser()->lock('FOR NO KEY UPDATE')->first();
            if ($balance && (float) $balance->reserved_balance > 0) {
                return false;
            }

            if ($this->hasActiveAuctions() || $this->isLeadingActiveAuction()) {
                return false;
            }

            $current = static::query()->whereKey($id)->notAnonymized()->lockForUpdate()->first();
            if ($current === null) {
                return false;
            }

            $previousAvatar = $current->profile_picture;
            static::query()->whereKey($id)->update($attributes);

            // ON DELETE CASCADE doesn't cover these: the authenticated_user row is kept
            $this->autoBids()->delete();
            $this->followedAuctions()->detach();
            PasswordResetToken::where('id_user', $this->id)->delete();
            $this->authenticatedUser()->update(['credit_balance' => 0]);
            $this->notifications()->delete(); // bid_notification / auction_notification rows cascade

            return true;
        }, 3);

        if ($anonymized) {
            $this->deleteStoredAvatar($previousAvatar);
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

    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(Review::class, Auction::class, 'id_owner', 'id_auction');
    }

    public function reviewStats(): array
    {
        $average = $this->reviews()->avg('rating');

        return [
            'rating' => $average !== null ? round((float) $average, 1) : null,
            'count' => $this->reviews()->count(),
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
                'doesnt_end_with:'.self::ANONYMIZED_EMAIL_SUFFIX,
                Rule::unique('users', 'email')->ignore($user),
            ],
            'password' => [
                $user ? 'nullable' : 'required',
                'string',
                Password::min(8)->letters()->numbers()->symbols(),
                'confirmed',
            ],
        ];
    }
}
