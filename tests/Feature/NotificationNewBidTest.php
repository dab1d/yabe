<?php

namespace Tests\Feature;

use App\Events\NewBidNotification;
use App\Models\Auction;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class NotificationNewBidTest extends TestCase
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

    private function bid(User $user, float $amount): void
    {
        $this->flushSession()
            ->actingAs($user)
            ->post(route('auctions.bid', $this->auction), ['amount' => $amount])
            ->assertSessionHas('success');
    }

    private function newBidNotifications(User $user)
    {
        return $user->notifications()->where('type', 'newBid')->get();
    }

    public function test_a_previous_bidder_is_notified_about_a_new_bid(): void
    {
        $first = User::factory()->member()->create();
        $second = User::factory()->member()->create();

        $this->bid($first, 100);
        $this->bid($second, 110);

        $notifications = $this->newBidNotifications($first);

        $this->assertCount(1, $notifications);
        $this->assertSame(
            'A new bid has been placed on the auction "Zorblax auction".',
            $notifications->first()->message
        );
        $this->assertSame($this->auction->id, $notifications->first()->relatedAuction()?->id);
        $this->assertDatabaseHas('bid_notification', [
            'id_notification' => $notifications->first()->id,
            'id_bid' => $this->auction->bids()->orderByDesc('id')->value('id'),
        ]);
    }

    public function test_the_bidder_is_not_notified_about_their_own_bid(): void
    {
        $first = User::factory()->member()->create();
        $second = User::factory()->member()->create();

        $this->bid($first, 100);
        $this->bid($second, 110);

        $this->assertCount(0, $this->newBidNotifications($second));
    }

    public function test_every_previous_bidder_gets_one_notification_per_new_bid(): void
    {
        $first = User::factory()->member()->create();
        $second = User::factory()->member()->create();
        $third = User::factory()->member()->create();

        $this->bid($first, 100);
        $this->bid($second, 110);
        $this->bid($third, 120);

        $this->assertCount(2, $this->newBidNotifications($first));
        $this->assertCount(1, $this->newBidNotifications($second));
        $this->assertCount(0, $this->newBidNotifications($third));
    }

    public function test_blocked_bidders_are_not_notified(): void
    {
        $first = User::factory()->member()->create();
        $second = User::factory()->member()->create();

        $this->bid($first, 100);
        $first->update(['is_blocked' => true]);
        $this->bid($second, 110);

        $this->assertCount(0, $this->newBidNotifications($first));
    }

    public function test_anonymized_bidders_are_not_notified(): void
    {
        $first = User::factory()->member()->create();
        $second = User::factory()->member()->create();

        $this->bid($first, 100);
        $first->update(['name' => User::DELETED_NAME, 'is_blocked' => true]);
        $this->bid($second, 110);

        $this->assertCount(0, $this->newBidNotifications($first));
    }

    public function test_the_owner_gets_one_notification_per_bid(): void
    {
        $first = User::factory()->member()->create();
        $second = User::factory()->member()->create();

        $this->bid($first, 100);
        $this->bid($second, 110);

        $this->assertCount(2, $this->newBidNotifications($this->owner));
        $this->assertSame(2, Notification::where('id_user', $this->owner->id)->count());
    }

    public function test_a_new_bid_broadcasts_a_private_notification_to_the_owner(): void
    {
        Event::fake([NewBidNotification::class]);

        $bidder = User::factory()->member()->create();
        $this->bid($bidder, 100);

        Event::assertDispatched(
            NewBidNotification::class,
            fn (NewBidNotification $event) => $event->notification->id_user === $this->owner->id
        );
        Event::assertNotDispatched(
            NewBidNotification::class,
            fn (NewBidNotification $event) => $event->notification->id_user === $bidder->id
        );

        $event = Event::dispatched(NewBidNotification::class)->first()[0];
        $channels = $event->broadcastOn();

        $this->assertCount(1, $channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        $this->assertSame('private-App.Models.User.'.$this->owner->id, $channels[0]->name);
    }

    public function test_a_new_bid_broadcasts_to_the_owner_and_previous_bidders_only(): void
    {
        Event::fake([NewBidNotification::class]);

        $first = User::factory()->member()->create();
        $second = User::factory()->member()->create();

        $this->bid($first, 100);
        $this->bid($second, 110);

        $recipients = Event::dispatched(NewBidNotification::class)
            ->map(fn (array $dispatch) => $dispatch[0]->notification->id_user)
            ->all();

        // First bid notifies the owner; the second notifies the owner and the first bidder.
        $this->assertEqualsCanonicalizing([$this->owner->id, $this->owner->id, $first->id], $recipients);
        $this->assertNotContains($second->id, $recipients);
    }
}
