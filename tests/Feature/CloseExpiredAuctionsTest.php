<?php

namespace Tests\Feature;

use App\Events\AuctionEndedNotification;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class CloseExpiredAuctionsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_expired_auction_closes_and_notifies_owner_winner_and_other_bidders_once(): void
    {
        Event::fake([AuctionEndedNotification::class]);
        $owner = User::factory()->member()->create();
        $losingBidder = User::factory()->member()->create();
        $winner = User::factory()->member()->create();
        $auction = Auction::factory()->create([
            'title' => 'Closing auction',
            'id_owner' => $owner->id,
        ]);
        $this->startAuctionInPast($auction);

        Bid::create([
            'amount' => 100,
            'id_auction' => $auction->id,
            'id_bidder' => $losingBidder->id,
        ]);
        Bid::create([
            'amount' => 110,
            'id_auction' => $auction->id,
            'id_bidder' => $winner->id,
        ]);
        $this->expire($auction);

        $this->assertSame(1, Auction::closeExpired());

        $auction->refresh();
        $winningBid = $auction->bids()->where('id_bidder', $winner->id)->sole();
        $this->assertSame('ended', $auction->status);
        $this->assertSame($winningBid->id, $auction->id_winning_bid);
        $transaction = DB::table('transaction')->where('id_user', $winner->id)->sole();
        $this->assertDatabaseHas('payment', [
            'id_transaction' => $transaction->id,
            'id_auction' => $auction->id,
        ]);
        $this->assertDatabaseHas('authenticated_user', [
            'id_user' => $winner->id,
            'credit_balance' => '890.00',
            'reserved_balance' => '0.00',
        ]);

        $ownerNotification = Notification::where('id_user', $owner->id)
            ->where('type', 'auctionEnded')
            ->sole();
        $winnerNotification = Notification::where('id_user', $winner->id)
            ->where('type', 'auctionWon')
            ->sole();
        $loserNotification = Notification::where('id_user', $losingBidder->id)
            ->where('type', 'auctionEnded')
            ->sole();

        $this->assertSame("Your auction {$auction->title} has ended.", $ownerNotification->message);
        $this->assertSame("You won the auction {$auction->title}.", $winnerNotification->message);
        $this->assertSame("The auction {$auction->title} has ended.", $loserNotification->message);

        foreach ([$ownerNotification, $winnerNotification, $loserNotification] as $notification) {
            $this->assertDatabaseHas('auction_notification', [
                'id_notification' => $notification->id,
                'id_auction' => $auction->id,
            ]);
        }

        $this->actingAs($owner)
            ->get(route('users.notifications', $owner))
            ->assertOk()
            ->assertSee('Auction ended')
            ->assertSee("Your auction {$auction->title} has ended.");

        $this->flushSession()
            ->actingAs($winner)
            ->get(route('users.notifications', $winner))
            ->assertOk()
            ->assertSee('Auction won')
            ->assertSee("You won the auction {$auction->title}.")
            ->assertSee(route('auctions.show', $auction));

        $this->get(route('users.bids', $winner))->assertOk()->assertSee('Won');
        $this->flushSession()
            ->actingAs($losingBidder)
            ->get(route('users.bids', $losingBidder))
            ->assertOk()
            ->assertDontSee('Won');

        $this->assertSame(0, Auction::closeExpired());

        // pushed once to each of them, and not again by the second run
        $this->assertEqualsCanonicalizing(
            [$owner->id, $winner->id, $losingBidder->id],
            Event::dispatched(AuctionEndedNotification::class)->map(fn (array $dispatch) => $dispatch[0]->userId)->all()
        );

        $this->assertSame(
            3,
            Notification::whereIn('id_user', [$owner->id, $winner->id, $losingBidder->id])
                ->whereIn('type', ['auctionEnded', 'auctionWon'])
                ->count()
        );
    }

    public function test_expired_auction_below_reserve_closes_without_a_winner(): void
    {
        $owner = User::factory()->member()->create();
        $bidder = User::factory()->member()->create();
        $auction = Auction::factory()->create([
            'id_owner' => $owner->id,
            'reserve_price' => 150,
        ]);
        $this->startAuctionInPast($auction);

        Bid::create([
            'amount' => 100,
            'id_auction' => $auction->id,
            'id_bidder' => $bidder->id,
        ]);
        $this->expire($auction);

        $this->assertSame(1, Auction::closeExpired());

        $auction->refresh();
        $this->assertSame('ended', $auction->status);
        $this->assertNull($auction->id_winning_bid);
        $this->assertDatabaseHas('notification', [
            'type' => 'auctionEnded',
            'id_user' => $bidder->id,
            'message' => "The auction {$auction->title} has ended.",
        ]);
        $this->assertDatabaseMissing('notification', [
            'type' => 'auctionWon',
            'id_user' => $bidder->id,
        ]);
    }

    public function test_future_auction_is_not_closed(): void
    {
        $owner = User::factory()->member()->create();
        $auction = Auction::factory()->create(['id_owner' => $owner->id]);

        $this->assertSame(0, Auction::closeExpired());

        $this->assertSame('active', $auction->fresh()->status);
        $this->assertSame(0, Notification::where('id_user', $owner->id)->count());
    }

    public function test_expired_auction_without_bids_closes_and_notifies_only_the_owner(): void
    {
        $owner = User::factory()->member()->create();
        $auction = Auction::factory()->create(['id_owner' => $owner->id]);
        $this->startAuctionInPast($auction);
        $this->expire($auction);

        $this->assertSame(1, Auction::closeExpired());

        $auction->refresh();
        $this->assertSame('ended', $auction->status);
        $this->assertNull($auction->id_winning_bid);
        $this->assertDatabaseHas('notification', [
            'type' => 'auctionEnded',
            'id_user' => $owner->id,
            'message' => "Your auction {$auction->title} has ended.",
        ]);
        $this->assertSame(1, Notification::where('id_user', $owner->id)->count());
    }

    public function test_expired_stopped_auction_is_not_closed_or_notified(): void
    {
        $owner = User::factory()->member()->create();
        $auction = Auction::factory()->create([
            'id_owner' => $owner->id,
            'status' => 'stopped',
        ]);
        $this->startAuctionInPast($auction);
        $this->expire($auction);

        $this->assertSame(0, Auction::closeExpired());

        $auction->refresh();
        $this->assertSame('stopped', $auction->status);
        $this->assertNull($auction->id_winning_bid);
        $this->assertSame(0, Notification::where('id_user', $owner->id)->count());
    }

    public function test_visiting_an_expired_auction_shows_ended(): void
    {
        $owner = User::factory()->member()->create();
        $auction = Auction::factory()->create([
            'title' => 'Expired auction',
            'id_owner' => $owner->id,
        ]);
        $this->startAuctionInPast($auction);
        $this->expire($auction);

        $this->get(route('auctions.show', $auction))
            ->assertOk()
            ->assertSeeInOrder(['Time left:', 'Ended'])
            ->assertDontSee('minute ago')
            ->assertDontSee('minutes ago');
    }

    public function test_my_auctions_card_shows_ended_instead_of_counting_time(): void
    {
        $owner = User::factory()->member()->create();
        $auction = Auction::factory()->create([
            'title' => 'Expired auction card',
            'id_owner' => $owner->id,
        ]);
        $this->startAuctionInPast($auction);
        $this->expire($auction);

        $this->actingAs($owner)
            ->get(route('auctions.myAuctions', $owner))
            ->assertOk()
            ->assertSee('Expired auction card')
            ->assertSee('Ended')
            ->assertDontSee('minute ago')
            ->assertDontSee('minutes ago');
    }

    private function expire(Auction $auction): void
    {
        DB::table('auction')->where('id', $auction->id)->update([
            'end_date' => DB::raw("CURRENT_TIMESTAMP - INTERVAL '1 minute'"),
        ]);
    }

    private function startAuctionInPast(Auction $auction): void
    {
        DB::table('auction')->where('id', $auction->id)->update([
            'start_date' => DB::raw("CURRENT_TIMESTAMP - INTERVAL '2 hours'"),
        ]);
    }
}
