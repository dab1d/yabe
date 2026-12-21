<?php

namespace Database\Factories;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            // the model hashes it (cast 'hashed')
            'password_hash' => 'password',
        ];
    }

    // A member (authenticated_user row) that can sell and bid, with this credit balance.
    public function member(float $balance = 1000): static
    {
        return $this->afterCreating(fn ($user) => DB::table('authenticated_user')->insert(['id_user' => $user->id, 'credit_balance' => $balance]));
    }

    public function admin(?array $permissions = null): static
    {
        $permissions ??= array_keys(Admin::PERMISSIONS);

        return $this->afterCreating(function ($user) use ($permissions) {
            DB::table('admin')->insert(['id_user' => $user->id]);

            if ($permissions !== []) {
                DB::table('admin_permission')->insert(array_map(
                    fn (string $permission) => ['id_admin' => $user->id, 'permission' => $permission],
                    $permissions
                ));
            }
        });
    }
}
