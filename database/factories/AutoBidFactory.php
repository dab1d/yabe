<?php

namespace Database\Factories;

use App\Models\Auction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AutoBidFactory extends Factory
{
    public function definition(): array
    {
        return [
            'max_amount' => 100,
            'is_active' => true,
            'id_user' => User::factory()->member(),
            'id_auction' => Auction::factory(),
        ];
    }
}
