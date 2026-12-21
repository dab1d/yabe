<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuctionTest extends TestCase
{
    public function test_home_page_displays_an_auction_cover(): void
    {
        $this->get(route('home', ['q' => '#1']))
            ->assertOk()
            ->assertSee('src="'.asset('uploads/items/seiko_1.jpg').'"', false);
    }

    public function test_guest_can_view_auction_details_and_bidding_history(): void
    {
        $this->get(route('auctions.show', ['auction' => 1]))
            ->assertOk()
            ->assertSee('Seiko Presage Automatic')
            ->assertViewHas('auction', fn ($auction) => $auction->item->images->first()?->path === 'uploads/items/seiko_1.jpg')
            ->assertSee('src="'.asset('uploads/items/seiko_1.jpg').'"', false)
            ->assertSeeInOrder([
                'Bidding history', 'Bidder', 'Amount (€)', 'Date &amp; Time',
                'Adan Ferreira', '180.00€', 'Sara Ferreira', '200.00€',
            ], false)
            ->assertSee('180.00€')
            ->assertSee('220.00€');

        $response = $this->get(route('auctions.bids', ['auction' => 1]))
            ->assertOk()
            ->assertJsonStructure([
                'bids' => [
                    ['id', 'amount', 'bid_date', 'bidder_name'],
                ],
            ])
            ->assertJsonPath('bids.0.bidder_name', 'Adan Ferreira')
            ->assertJsonPath('bids.1.bidder_name', 'Sara Ferreira')
            ->assertJsonMissingPath('bids.0.id_bidder');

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

    public function test_auctions_page_lists_all_public_auctions(): void
    {
        $this->get(route('auctions'))
            ->assertOk()
            ->assertSee('Seiko Presage Automatic')
            ->assertSee('Nespresso Vertuo Machine')
            ->assertSee('Ended')
            ->assertDontSee('Box of Jazz Vinyl LPs')
            ->assertDontSee('Teak Coffee Table');
    }
}
