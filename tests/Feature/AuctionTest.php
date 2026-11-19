<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuctionTest extends TestCase
{
    public function test_guest_can_view_auction_details_and_bidding_history(): void
    {
        $this->get(route('auctions.show', ['auction' => 1]))
            ->assertOk()
            ->assertSee('Seiko Presage Automatic')
            ->assertSee('Bidding history')
            ->assertSee('180.00€')
            ->assertSee('220.00€');

        $response = $this->get(route('auctions.bids', ['auction' => 1]))
            ->assertOk()
            ->assertJsonStructure([
                'bids' => [
                    ['id', 'amount', 'bid_date'],
                ],
            ]);

        $this->assertSame(
            [180.0, 200.0, 220.0],
            array_map('floatval', $response->json('bids.*.amount'))
        );
    }

    public function test_guest_can_view_an_auction_without_bids(): void
    {
        $this->get(route('auctions.bids', ['auction' => 2]))
            ->assertOk()
            ->assertExactJson(['bids' => []]);
    }
}
