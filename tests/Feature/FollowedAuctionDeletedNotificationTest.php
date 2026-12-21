<?php

namespace Tests\Feature;

use App\Events\FollowedAuctionDeletedNotification;
use App\Models\Auction;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

// US51 / TRAN08: followers are told when the owner deletes an auction they follow
class FollowedAuctionDeletedNotificationTest extends TestCase
{
    use DatabaseTransactions;

    private function follow(User $user, Auction $auction): void
    {
        DB::table('follow_auction')->insert(['id_user' => $user->id, 'id_auction' => $auction->id]);
    }

    private function deleteAs(User $owner, Auction $auction)
    {
        return $this->actingAs($owner)
            ->delete(route('auctions.destroy', $auction))
            ->assertRedirect(route('home'));
    }

    public function test_followers_are_notified_when_the_auction_is_deleted(): void
    {
        Event::fake([FollowedAuctionDeletedNotification::class]);
        $owner = User::factory()->member()->create();
        $auction = Auction::factory()->create(['id_owner' => $owner->id, 'title' => 'Zorblax lamp']);
        [$first, $second] = User::factory()->member()->count(2)->create();
        $this->follow($first, $auction);
        $this->follow($second, $auction);

        $this->deleteAs($owner, $auction);

        foreach ([$first, $second] as $follower) {
            $notification = Notification::where('id_user', $follower->id)->where('type', 'followedDeleted')->sole();
            $this->assertSame('The auction Zorblax lamp you follow was deleted.', $notification->message);
            // the auction is gone, so the link becomes NULL but the notification stays
            $this->assertDatabaseHas('auction_notification', ['id_notification' => $notification->id, 'id_auction' => null]);
            Event::assertDispatched(FollowedAuctionDeletedNotification::class, fn ($event) => $event->userId === $follower->id);
        }
        $this->assertSame(0, Notification::where('id_user', $owner->id)->count());
    }

    public function test_blocked_followers_are_not_notified(): void
    {
        Event::fake([FollowedAuctionDeletedNotification::class]);
        $owner = User::factory()->member()->create();
        $auction = Auction::factory()->create(['id_owner' => $owner->id]);
        $blocked = User::factory()->member()->create(['is_blocked' => true]);
        $this->follow($blocked, $auction);

        $this->deleteAs($owner, $auction);

        $this->assertSame(0, Notification::where('id_user', $blocked->id)->count());
        Event::assertNotDispatched(FollowedAuctionDeletedNotification::class);
    }

    public function test_auction_without_followers_creates_no_notification(): void
    {
        Event::fake([FollowedAuctionDeletedNotification::class]);
        $owner = User::factory()->member()->create();
        $auction = Auction::factory()->create(['id_owner' => $owner->id]);
        $before = Notification::where('type', 'followedDeleted')->count();

        $this->deleteAs($owner, $auction);

        $this->assertSame($before, Notification::where('type', 'followedDeleted')->count());
        Event::assertNotDispatched(FollowedAuctionDeletedNotification::class);
    }

    public function test_follower_sees_the_notification_without_a_link_to_the_deleted_auction(): void
    {
        Event::fake([FollowedAuctionDeletedNotification::class]);
        $owner = User::factory()->member()->create();
        $auction = Auction::factory()->create(['id_owner' => $owner->id, 'title' => 'Zorblax lamp']);
        $follower = User::factory()->member()->create();
        $this->follow($follower, $auction);
        $this->deleteAs($owner, $auction);

        $this->flushSession()
            ->actingAs($follower)
            ->get(route('users.notifications', $follower))
            ->assertOk()
            ->assertSee('Followed auction removed')
            ->assertSee('The auction Zorblax lamp you follow was deleted.')
            ->assertDontSee(route('auctions.show', $auction));
    }
}
