<?php

namespace Tests\Feature;

use App\Events\AuctionStoppedNotification;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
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
        Event::fake([AuctionStoppedNotification::class]);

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

        $returnUrl = route('admin.auctions.index', ['q' => 'Irregular auction', 'status' => 'active']);
        $this->actingAs(User::factory()->admin()->create())
            ->from($returnUrl)
            ->post(route('admin.auctions.stop', $auction))
            ->assertRedirect($returnUrl)
            ->assertSessionHas('success', 'Auction stopped.');

        $this->assertSame('stopped', $auction->fresh()->status);

        $recipients = [
            $owner->id => 'An auction you own or participate in was stopped by an administrator.',
            $firstBidder->id => 'An auction you own or participate in was stopped by an administrator.',
            $secondBidder->id => 'An auction you own or participate in was stopped by an administrator.',
        ];

        $notifications = Notification::query()
            ->join('auction_notification', 'auction_notification.id_notification', '=', 'notification.id')
            ->where('auction_notification.id_auction', $auction->id)
            ->where('notification.type', 'auctionStopped')
            ->get(['notification.*']);

        $expectedRecipientIds = array_map('intval', array_keys($recipients));
        sort($expectedRecipientIds);
        $this->assertSame(
            $expectedRecipientIds,
            $notifications->pluck('id_user')->map(fn ($id) => (int) $id)->sort()->values()->all()
        );

        foreach ($recipients as $userId => $message) {
            $notification = $notifications->sole(fn ($notification) => (int) $notification->id_user === (int) $userId);

            $this->assertSame($message, $notification->message);
            $this->assertDatabaseHas('auction_notification', [
                'id_notification' => $notification->id,
                'id_auction' => $auction->id,
            ]);
        }

        Event::assertDispatched(AuctionStoppedNotification::class, count($recipients));
        foreach (array_keys($recipients) as $userId) {
            Event::assertDispatched(
                AuctionStoppedNotification::class,
                fn (AuctionStoppedNotification $event) => $event->userId === (int) $userId
                    && $event->broadcastOn()[0]->name === 'private-App.Models.User.'.$userId
            );
        }

        $this->flushSession()
            ->actingAs($secondBidder)
            ->post(route('auctions.bid', $auction), ['amount' => 18])
            ->assertNotFound();

        $this->assertSame(3, $auction->bids()->count());
    }

    public function test_only_active_auctions_can_be_stopped(): void
    {
        Event::fake([AuctionStoppedNotification::class]);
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

        Event::assertNotDispatched(AuctionStoppedNotification::class);
    }

    public function test_stopping_a_non_active_auction_without_referer_redirects_to_admin_auctions(): void
    {
        Event::fake([AuctionStoppedNotification::class]);
        $admin = User::factory()->admin()->create();
        $auction = Auction::factory()->create(['status' => 'draft']);

        $this->actingAs($admin)
            ->post(route('admin.auctions.stop', $auction))
            ->assertRedirect(route('admin.auctions.index'))
            ->assertSessionHasErrors('auction');

        Event::assertNotDispatched(AuctionStoppedNotification::class);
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
