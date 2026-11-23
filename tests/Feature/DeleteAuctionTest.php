<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DeleteAuctionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->delete(route('auctions.destroy', ['auction' => 2]))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('auction', ['id' => 2]);
    }

    public function test_another_user_gets_403(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->delete(route('auctions.destroy', ['auction' => 2]))
            ->assertForbidden();

        $this->assertDatabaseHas('auction', ['id' => 2]);
    }

    public function test_owner_deletes_auction_without_bids(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->delete(route('auctions.destroy', ['auction' => 4]))
            ->assertRedirect(route('home'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('auction', ['id' => 4]);
        $this->assertDatabaseMissing('item', ['id_auction' => 4]);
    }

    public function test_auction_with_bids_is_not_deleted(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->from(route('auctions.show', ['auction' => 1]))
            ->delete(route('auctions.destroy', ['auction' => 1]))
            ->assertRedirect(route('auctions.show', ['auction' => 1]))
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('auction', ['id' => 1]);
        $this->assertDatabaseHas('bid', ['id_auction' => 1]);
    }
}
