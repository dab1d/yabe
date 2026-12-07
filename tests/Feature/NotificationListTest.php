<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// US32 on populate.sql: user 7 has 101 (auctionWon, auction 7), user 5 has 103 (auctionWon, auction 8),
// user 3 owns auctions 1-2 and gets newBid notifications from the bid trigger; users 8 and 9 have none.
class NotificationListTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('users.notifications', ['user' => 7]))
            ->assertRedirect(route('login'));
    }

    public function test_another_user_cannot_view_notifications(): void
    {
        $this->actingAs(User::findOrFail(5))
            ->get(route('users.notifications', ['user' => 7]))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_when_marking_a_notification_as_read(): void
    {
        $notification = Notification::factory()->create(['id_user' => 8]);

        $this->patch(route('notifications.read', $notification), ['is_read' => true])
            ->assertRedirect(route('login'));

        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_another_user_cannot_mark_a_notification_as_read(): void
    {
        $notification = Notification::factory()->create(['id_user' => 8]);

        $this->actingAs(User::findOrFail(9))
            ->patch(route('notifications.read', $notification), ['is_read' => true])
            ->assertForbidden();

        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_owner_can_mark_a_notification_as_read_and_it_is_no_longer_new(): void
    {
        $notification = Notification::factory()->create(['id_user' => 8]);

        $this->actingAs(User::findOrFail(8))
            ->from(route('users.notifications', ['user' => 8]))
            ->patch(route('notifications.read', $notification), ['is_read' => true])
            ->assertRedirect(route('users.notifications', ['user' => 8]));

        $this->assertDatabaseHas('notification', [
            'id' => $notification->id,
            'is_read' => true,
        ]);

        $this->get(route('users.notifications', ['user' => 8]))
            ->assertOk()
            ->assertDontSee('Unread')
            ->assertDontSee('Mark as read');
    }

    public function test_invalid_mark_as_read_data_returns_validation_errors_without_changes(): void
    {
        $notification = Notification::factory()->create(['id_user' => 8]);

        $this->actingAs(User::findOrFail(8))
            ->from(route('users.notifications', ['user' => 8]))
            ->patch(route('notifications.read', $notification), ['is_read' => false])
            ->assertRedirect(route('users.notifications', ['user' => 8]))
            ->assertSessionHasErrors('is_read');

        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_unknown_user_returns_not_found(): void
    {
        $this->actingAs(User::findOrFail(7))
            ->get(route('users.notifications', ['user' => 999999]))
            ->assertNotFound();
    }

    public function test_owner_sees_their_notifications(): void
    {
        $this->actingAs(User::findOrFail(7))
            ->get(route('users.notifications', ['user' => 7]))
            ->assertOk()
            ->assertViewIs('notifications.index')
            ->assertSee('<title>Notifications</title>', false)
            ->assertSee('Auction won')
            ->assertSee('You won the auction KitchenAid Stand Mixer.')
            ->assertSee('Unread')
            ->assertSee(route('auctions.show', 7));
    }

    public function test_only_the_owners_notifications_are_listed(): void
    {
        Notification::factory()->create(['id_user' => 8, 'message' => 'Zorblax for user 8']);
        Notification::factory()->create(['id_user' => 9, 'message' => 'Quixelmop for user 9']);

        $this->actingAs(User::findOrFail(8))
            ->get(route('users.notifications', ['user' => 8]))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications) => $notifications->pluck('id_user')->unique()->all() === [8])
            ->assertSee('Zorblax for user 8')
            ->assertDontSee('Quixelmop for user 9')
            ->assertDontSee('You won the auction KitchenAid Stand Mixer.');
    }

    public function test_notifications_are_listed_newest_first(): void
    {
        Notification::factory()->create(['id_user' => 8, 'message' => 'Middle one', 'creation_date' => now()->subDays(2)]);
        Notification::factory()->create(['id_user' => 8, 'message' => 'Newest one', 'creation_date' => now()->subHour()]);
        Notification::factory()->create(['id_user' => 8, 'message' => 'Oldest one', 'creation_date' => now()->subDays(5)]);

        $this->actingAs(User::findOrFail(8))
            ->get(route('users.notifications', ['user' => 8]))
            ->assertOk()
            ->assertSeeInOrder(['Newest one', 'Middle one', 'Oldest one']);
    }

    public function test_new_bid_notification_links_to_the_auction_of_the_bid(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->get(route('users.notifications', ['user' => 3]))
            ->assertOk()
            ->assertSee('New bid')
            ->assertSee('A new bid has been placed on your auction.')
            ->assertSee(route('auctions.show', 1));
    }

    public function test_read_notification_and_hidden_auction_have_no_badge_or_link(): void
    {
        // auction 10 is stopped, so its page answers 404
        Notification::factory()->read()->forAuction(Auction::findOrFail(10), 'auctionStopped')
            ->create(['id_user' => 8, 'message' => 'Your auction was stopped.']);

        $this->actingAs(User::findOrFail(8))
            ->get(route('users.notifications', ['user' => 8]))
            ->assertOk()
            ->assertSee('Auction stopped')
            ->assertDontSee('Unread')
            ->assertDontSee(route('auctions.show', 10));
    }

    public function test_owner_without_notifications_sees_empty_state(): void
    {
        $this->actingAs(User::findOrFail(9))
            ->get(route('users.notifications', ['user' => 9]))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications) => $notifications->isEmpty())
            ->assertSee('You have no notifications yet.');
    }

    public function test_navbar_links_to_own_notifications_only_when_signed_in(): void
    {
        $this->get(route('home'))
            ->assertDontSee(route('users.notifications', ['user' => 7]));

        $this->actingAs(User::findOrFail(7))
            ->get(route('home'))
            ->assertSee(route('users.notifications', ['user' => 7]));
    }
}
