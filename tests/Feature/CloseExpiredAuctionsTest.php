<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CloseExpiredAuctionsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_expired_auction_closes_and_notifies_owner_winner_and_other_bidders_once(): void
    {
        $owner = User::factory()->member()->create();
        $losingBidder = User::factory()->member()->create();
        $winner = User::factory()->member()->create();
        $auction = Auction::factory()->create([
            'title' => 'Closing auction',
            'id_owner' => $owner->id,
        ]);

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
        DB::table('auction')->where('id', $auction->id)->update(['end_date' => now()->subMinute()]);

        $this->artisan('auctions:close-expired')
            ->expectsOutput('Closed 1 expired auction(s).')
            ->assertSuccessful();

        $auction->refresh();
        $winningBid = $auction->bids()->where('id_bidder', $winner->id)->sole();
        $this->assertSame('ended', $auction->status);
        $this->assertSame($winningBid->id, $auction->id_winning_bid);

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

        $this->actingAs($winner)
            ->get(route('users.notifications', $winner))
            ->assertOk()
            ->assertSee('Auction won')
            ->assertSee("You won the auction {$auction->title}.");

        $this->artisan('auctions:close-expired')->assertSuccessful();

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

        Bid::create([
            'amount' => 100,
            'id_auction' => $auction->id,
            'id_bidder' => $bidder->id,
        ]);
        DB::table('auction')->where('id', $auction->id)->update(['end_date' => now()->subMinute()]);

        $this->artisan('auctions:close-expired')->assertSuccessful();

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

        $this->artisan('auctions:close-expired')
            ->expectsOutput('Closed 0 expired auction(s).')
            ->assertSuccessful();

        $this->assertSame('active', $auction->fresh()->status);
        $this->assertSame(0, Notification::where('id_user', $owner->id)->count());
    }
}
