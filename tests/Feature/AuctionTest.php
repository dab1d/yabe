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
            ->assertViewHas('auction', fn ($auction) => $auction->item->images->first()?->path === 'uploads/items/seiko_1.jpg')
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

        // app.js passes this to new Date(), which needs the timezone
        $this->assertStringEndsWith('Z', $response->json('bids.0.bid_date'));
    }

    public function test_guest_can_view_an_auction_without_bids(): void
    {
        $this->get(route('auctions.bids', ['auction' => 2]))
            ->assertOk()
            ->assertExactJson(['bids' => []]);
    }

    public function test_draft_and_stopped_auctions_are_not_public(): void
    {
        foreach ([9, 10] as $auctionId) {
            $this->get(route('auctions.show', ['auction' => $auctionId]))
                ->assertNotFound();

            $this->get(route('auctions.bids', ['auction' => $auctionId]))
                ->assertNotFound();
        }
    }

    public function test_ended_auction_remains_public(): void
    {
        $this->get(route('auctions.show', ['auction' => 12]))
            ->assertOk()
            ->assertSee('Nespresso Vertuo Machine');
    }

    public function test_deleted_auction_is_not_found(): void
    {
        $this->get(route('auctions.show', ['auction' => 999]))
            ->assertNotFound();

        $this->get(route('auctions.bids', ['auction' => 999]))
            ->assertNotFound();
    }
}
