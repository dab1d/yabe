<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\Rule;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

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

    public static function normalizeEmail(mixed $email): string
    {
        return strtolower((string) $email);
    }

    public static function accountRules(bool $passwordRequired, ?int $exceptUserId = null): array
    {
        $uniqueEmail = Rule::unique('users', 'email');

        if ($exceptUserId !== null) {
            $uniqueEmail->ignore($exceptUserId);
        }

        return [
            'name' => ['required', 'string', 'max:250'],
            'email' => ['required', 'string', 'email', 'max:250', $uniqueEmail],
            'password' => [
                $passwordRequired ? 'required' : 'nullable',
                'string',
                'min:4',
                'confirmed',
            ],
        ];
    }
}
