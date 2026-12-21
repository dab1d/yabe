<?php

namespace Tests\Feature;

use App\Events\BidPlaced;
use App\Events\NewBidNotification;
use App\Models\Auction;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AuctionBidRealtimeTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    private Auction $auction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->member()->create();
        $this->auction = Auction::factory()->withItem('Zorblax lamp')->create([
            'title' => 'Zorblax auction',
            'start_price' => 100,
            'min_increment' => 10,
            'id_owner' => $this->owner->id,
        ]);
    }

    public function test_accepted_bid_broadcasts_auction_update_on_its_public_channel(): void
    {
        Event::fake([BidPlaced::class, NewBidNotification::class]);

        $bidder = User::factory()->member()->create();

        $this->actingAs($bidder)
            ->post(route('auctions.bid', $this->auction), ['amount' => 100])
            ->assertSessionHas('success');

        Event::assertDispatchedTimes(BidPlaced::class, 1);
        Event::assertDispatched(BidPlaced::class, function (BidPlaced $event) {
            $channels = $event->broadcastOn();

            return $event->auctionId === $this->auction->id
                && $event->broadcastAs() === 'auction.bidPlaced'
                && $event->broadcastWith() === []
                && count($channels) === 1
                && $channels[0] instanceof Channel
                && ! $channels[0] instanceof PrivateChannel
                && $channels[0]->name === 'auction.'.$this->auction->id;
        });
    }

    public function test_buy_now_broadcasts_the_bid_and_notifies_other_recipients(): void
    {
        $this->auction->update(['buy_now_price' => 150]);
        $previousBidder = User::factory()->member()->create();
        $this->auction->bids()->create(['amount' => 100, 'id_bidder' => $previousBidder->id]);
        $buyer = User::factory()->member()->create();
        Event::fake([BidPlaced::class, NewBidNotification::class]);

        $this->actingAs($buyer)
            ->post(route('auctions.buyNow', $this->auction))
            ->assertSessionHas('success');

        Event::assertDispatchedTimes(BidPlaced::class, 1);
        Event::assertDispatchedTimes(NewBidNotification::class, 2);
        $this->assertEqualsCanonicalizing(
            [$this->owner->id, $previousBidder->id],
            Event::dispatched(NewBidNotification::class)->map(fn (array $dispatch) => $dispatch[0]->userId)->all()
        );
    }

    public function test_rejected_bid_does_not_broadcast_an_auction_update(): void
    {
        Event::fake([BidPlaced::class, NewBidNotification::class]);

        $bidder = User::factory()->member()->create();

        DB::beginTransaction();
        try {
            $response = $this->actingAs($bidder)
                ->post(route('auctions.bid', $this->auction), ['amount' => 50]);
        } finally {
            DB::rollBack();
        }

        $response->assertSessionHasErrors('amount');
        Event::assertNotDispatched(BidPlaced::class);
    }

    public function test_guest_auction_page_exposes_reverb_settings_and_no_polling(): void
    {
        config([
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.reverb_client.port' => '8080',
        ]);

        $this->get(route('auctions.show', $this->auction))
            ->assertOk()
            ->assertSee('name="reverb-key"', false)
            ->assertSee('content="test-key"', false)
            ->assertSee('name="reverb-port"', false)
            ->assertSee('content="8080"', false)
            ->assertSee('data-auction-id="'.$this->auction->id.'"', false)
            ->assertDontSee('data-poll', false);
    }

    public function test_member_auction_page_keeps_private_notification_subscription_data(): void
    {
        config([
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.reverb_client.port' => '8080',
        ]);

        $member = User::factory()->member()->create();

        $this->actingAs($member)
            ->get(route('auctions.show', $this->auction))
            ->assertOk()
            ->assertSee('name="reverb-user" content="'.$member->id.'"', false)
            ->assertSee('name="notifications-url"', false)
            ->assertSee('data-auction-id="'.$this->auction->id.'"', false)
            ->assertDontSee('data-poll', false);
    }

    public function test_ended_auction_page_does_not_subscribe_to_live_updates(): void
    {
        $ended = Auction::factory()->create([
            'status' => 'ended',
            'id_owner' => $this->owner->id,
        ]);

        $this->get(route('auctions.show', $ended))
            ->assertOk()
            ->assertDontSee('data-auction-id', false);
    }
}
