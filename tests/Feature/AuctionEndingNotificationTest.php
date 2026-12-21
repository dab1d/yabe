<?php

namespace Tests\Feature;

use App\Events\AuctionEndingNotification;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

// US49; guest and other-user access to the notifications page is covered by NotificationListTest.
class AuctionEndingNotificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_and_bidders_are_notified_once_when_the_end_is_near(): void
    {
        Event::fake([AuctionEndingNotification::class]);
        $owner = User::factory()->member()->create();
        $bidder = User::factory()->member()->create();
        $other = User::factory()->member()->create();
        $auction = Auction::factory()->create(['title' => 'Zorblax', 'id_owner' => $owner->id]);
        foreach ([[$bidder, 100], [$other, 110], [$bidder, 120]] as [$user, $amount]) {
            Bid::create(['amount' => $amount, 'id_auction' => $auction->id, 'id_bidder' => $user->id]);
        }

        $this->travelTo($auction->end_date->subHours(3));
        $this->artisan('auctions:notify-ending')->assertSuccessful();
        $this->assertDatabaseMissing('notification', ['type' => 'auctionEnding', 'id_user' => $owner->id]);

        $this->travelTo($auction->end_date->subHour());
        $this->artisan('auctions:notify-ending')->assertSuccessful();
        $this->artisan('auctions:notify-ending')->assertSuccessful();

        foreach ([[$owner, 'Your'], [$bidder, 'The'], [$other, 'The']] as [$user, $prefix]) {
            $notification = $user->notifications()->where('type', 'auctionEnding')->sole();
            $this->assertSame("$prefix auction Zorblax is ending soon.", $notification->message);
            $this->assertDatabaseHas('auction_notification', [
                'id_notification' => $notification->id,
                'id_auction' => $auction->id,
            ]);
        }

        // seeded auctions also end around the travelled time, so count only this auction's users
        $users = [$owner->id, $bidder->id, $other->id];
        $this->assertCount(3, Event::dispatched(AuctionEndingNotification::class, fn ($event) => in_array($event->userId, $users, true)));

        $this->actingAs($owner)
            ->get(route('users.notifications', $owner))
            ->assertOk()
            ->assertSee('Your auction Zorblax is ending soon.')
            ->assertSee(route('auctions.show', $auction));
    }

    public function test_finished_and_stopped_auctions_are_not_notified(): void
    {
        $owner = User::factory()->member()->create();
        Auction::factory()->create(['id_owner' => $owner->id, 'start_date' => now()->subDay(), 'end_date' => now()->subMinute()]);
        Auction::factory()->create(['id_owner' => $owner->id, 'end_date' => now()->addHour(), 'status' => 'stopped']);

        $this->artisan('auctions:notify-ending')->assertSuccessful();

        $this->assertDatabaseMissing('notification', ['type' => 'auctionEnding', 'id_user' => $owner->id]);
    }
}
