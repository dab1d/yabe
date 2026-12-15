<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminStopAuctionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $auction = Auction::factory()->create();

        $this->post(route('admin.auctions.stop', $auction))
            ->assertRedirect(route('login'));

        $this->assertSame('active', $auction->fresh()->status);
    }

    public function test_member_is_forbidden_from_stopping_an_auction(): void
    {
        $auction = Auction::factory()->create();

        $this->actingAs(User::factory()->member()->create())
            ->post(route('admin.auctions.stop', $auction))
            ->assertForbidden();

        $this->assertSame('active', $auction->fresh()->status);
    }

    public function test_admin_stops_active_auction_and_notifies_owner_and_distinct_bidders(): void
    {
        $owner = User::factory()->member()->create();
        $firstBidder = User::factory()->member()->create();
        $secondBidder = User::factory()->member()->create();
        $auction = Auction::factory()->create([
            'title' => 'Irregular auction',
            'id_owner' => $owner->id,
        ]);

        Bid::create(['amount' => 15, 'id_auction' => $auction->id, 'id_bidder' => $firstBidder->id]);
        Bid::create(['amount' => 16, 'id_auction' => $auction->id, 'id_bidder' => $secondBidder->id]);
        Bid::create(['amount' => 17, 'id_auction' => $auction->id, 'id_bidder' => $firstBidder->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.auctions.stop', $auction))
            ->assertRedirect(route('admin.auctions.index'))
            ->assertSessionHas('success', 'Auction stopped.');

        $this->assertSame('stopped', $auction->fresh()->status);

        $recipients = [
            $owner->id => 'An auction you own or participate in was stopped by an administrator.',
            $firstBidder->id => 'An auction you own or participate in was stopped by an administrator.',
            $secondBidder->id => 'An auction you own or participate in was stopped by an administrator.',
        ];

        foreach ($recipients as $userId => $message) {
            $notification = Notification::where('id_user', $userId)
                ->where('type', 'auctionStopped')
                ->sole();

            $this->assertSame($message, $notification->message);
            $this->assertDatabaseHas('auction_notification', [
                'id_notification' => $notification->id,
                'id_auction' => $auction->id,
            ]);
        }

        $this->assertSame(
            3,
            Notification::where('type', 'auctionStopped')
                ->whereIn('id_user', array_keys($recipients))
                ->count()
        );

        $this->flushSession()
            ->actingAs($secondBidder)
            ->post(route('auctions.bid', $auction), ['amount' => 18])
            ->assertNotFound();

        $this->assertSame(3, $auction->bids()->count());
    }

    public function test_only_active_auctions_can_be_stopped(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['draft', 'ended', 'stopped'] as $status) {
            $auction = Auction::factory()->create(['status' => $status]);

            $this->actingAs($admin)
                ->from(route('admin.auctions.index'))
                ->post(route('admin.auctions.stop', $auction))
                ->assertRedirect(route('admin.auctions.index'))
                ->assertSessionHasErrors('auction');

            $this->assertSame($status, $auction->fresh()->status);
        }
    }

    public function test_stop_action_is_shown_only_for_active_auctions(): void
    {
        $active = Auction::factory()->create(['title' => 'Active auction']);
        $stopped = Auction::factory()->create(['title' => 'Already stopped', 'status' => 'stopped']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.auctions.index'))
            ->assertOk()
            ->assertSee(route('admin.auctions.stop', $active))
            ->assertSee("return confirm('Stop this auction? This action cannot be undone.')", false)
            ->assertDontSee(route('admin.auctions.stop', $stopped));
    }
}
