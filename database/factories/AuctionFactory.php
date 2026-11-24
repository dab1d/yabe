<?php

namespace Database\Factories;

use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

class AuctionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'Factory auction',
            'description' => 'Created by a test.',
            'end_date' => now()->addDays(3),
            'start_price' => 15,
            'min_increment' => 1,
            'status' => 'active',
            // shortcut: reuses any seeded authenticated user, create one here once UserFactory matches the schema
            'id_owner' => fn () => DB::table('authenticated_user')->orderBy('id_user')->value('id_user'),
        ];
    }

    // Adds the auction's item, so its name is part of the search document (weight C).
    public function withItem(string $name): static
    {
        return $this->afterCreating(fn ($auction) => Item::create([
            'name' => $name,
            'description' => 'Item created by a test.',
            'condition' => 'used',
            'id_auction' => $auction->id,
            'id_category' => DB::table('category')->value('id'),
        ]));
    }
}
