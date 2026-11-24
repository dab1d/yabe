<?php

namespace Database\Factories;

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

    public function admin(): static
    {
        return $this->afterCreating(fn ($user) => DB::table('admin')->insert(['id_user' => $user->id]));
    }
}
