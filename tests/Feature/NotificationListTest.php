<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// US32 on populate.sql: user 7 has 101 (auctionWon, auction 7), user 5 has 103 (auctionWon, auction 8),
// user 3 owns auctions 1-2 and gets newBid notifications from the bid trigger; user 9 has none.
// User 8 gets auctionEnded notifications when populate.sql ends auctions 7-8, so the read-state tests use a fresh user.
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

        $this->patch(route('notifications.read', $notification))
            ->assertRedirect(route('login'));

        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_another_user_cannot_mark_a_notification_as_read(): void
    {
        $notification = Notification::factory()->create(['id_user' => 8]);

        $this->actingAs(User::findOrFail(9))
            ->patch(route('notifications.read', $notification))
            ->assertForbidden();

        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_owner_can_mark_a_notification_as_read_and_it_is_no_longer_new(): void
    {
        $user = User::factory()->member()->create();
        $notification = Notification::factory()->create(['id_user' => $user->id]);

        $this->actingAs($user)
            ->from(route('users.notifications', $user))
            ->patch(route('notifications.read', $notification))
            ->assertRedirect(route('users.notifications', $user));

        $this->assertDatabaseHas('notification', [
            'id' => $notification->id,
            'is_read' => true,
        ]);

        $this->get(route('users.notifications', $user))
            ->assertOk()
            ->assertDontSee('Unread')
            ->assertDontSee('Mark as read');
    }

    public function test_marking_a_notification_as_read_without_referer_redirects_to_notifications(): void
    {
        $user = User::factory()->member()->create();
        $notification = Notification::factory()->create(['id_user' => $user->id]);

        $this->actingAs($user)
            ->patch(route('notifications.read', $notification))
            ->assertRedirect(route('users.notifications', $user));

        $this->assertTrue($notification->fresh()->is_read);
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
            ->assertSee('A new bid has been placed on the auction "Seiko Presage Automatic".')
            ->assertSee(route('auctions.show', 1));
    }

    public function test_read_notification_and_hidden_auction_have_no_badge_or_link(): void
    {
        // auction 10 is stopped, so its page answers 404
        $user = User::factory()->member()->create();
        Notification::factory()->read()->forAuction(Auction::findOrFail(10), 'auctionStopped')
            ->create(['id_user' => $user->id, 'message' => 'Your auction was stopped.']);

        $this->actingAs($user)
            ->get(route('users.notifications', $user))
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

    public function test_json_request_returns_the_list_fragment_and_unread_count(): void
    {
        $user = User::factory()->member()->create();
        Notification::factory()->create(['id_user' => $user->id, 'message' => 'Fresh notification']);
        Notification::factory()->read()->create(['id_user' => $user->id, 'message' => 'Already read']);

        $response = $this->actingAs($user)
            ->getJson(route('users.notifications', $user))
            ->assertOk()
            ->assertJsonStructure(['unread', 'html']);

        $this->assertSame(1, $response->json('unread'));
        $this->assertStringContainsString('Fresh notification', $response->json('html'));
        $this->assertStringContainsString('Already read', $response->json('html'));
    }

    public function test_profile_and_its_json_preview_show_only_the_three_latest_notifications(): void
    {
        $user = User::factory()->member()->create();
        foreach (range(1, 5) as $minutesAgo) {
            Notification::factory()->create([
                'id_user' => $user->id,
                'message' => "Notification from $minutesAgo minutes ago",
                'creation_date' => now()->subMinutes($minutesAgo),
            ]);
        }

        $previewUrl = route('users.notifications', ['user' => $user, 'preview' => 1]);
        $latest = [
            'Notification from 1 minutes ago',
            'Notification from 2 minutes ago',
            'Notification from 3 minutes ago',
        ];

        $this->actingAs($user)->get(route('users.show', $user))
            ->assertOk()
            ->assertSee($previewUrl, false)
            ->assertSeeInOrder($latest)
            ->assertDontSee('Notification from 4 minutes ago');

        $preview = $this->getJson($previewUrl)->assertOk()->assertJsonPath('unread', 5);
        foreach ($latest as $message) {
            $this->assertStringContainsString($message, $preview->json('html'));
        }
        $this->assertStringNotContainsString('Notification from 4 minutes ago', $preview->json('html'));
        $this->assertStringNotContainsString('Notification from 5 minutes ago', $preview->json('html'));

        $this->get(route('users.notifications', $user))
            ->assertOk()
            ->assertSee('Notification from 5 minutes ago');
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
