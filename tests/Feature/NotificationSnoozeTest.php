<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// US63 / BR13: snoozing a notification type hides it (list, badge, profile) until snoozed_until passes,
// including the notifications of that type that arrive meanwhile.
class NotificationSnoozeTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->member()->create();
    }

    private function notification(string $type = 'auctionEnded', string $message = 'Zorblax ended.'): Notification
    {
        return Notification::factory()->create(['id_user' => $this->user->id, 'type' => $type, 'message' => $message]);
    }

    private function snooze(Notification $notification, mixed $hours = 24)
    {
        // AuthenticateSession logs out a session that still holds the previous user's password hash
        $this->flushSession();

        return $this->actingAs($this->user)
            ->from(route('users.notifications', $this->user))
            ->patch(route('notifications.snooze', $notification), ['hours' => $hours]);
    }

    private function unreadCount(): int
    {
        return $this->actingAs($this->user)
            ->getJson(route('users.notifications', $this->user))
            ->assertOk()
            ->json('unread');
    }

    public function test_snoozing_hides_that_type_from_the_list_and_the_badge_but_not_other_types(): void
    {
        $ended = $this->notification('auctionEnded', 'Zorblax ended.');
        $this->notification('auctionWon', 'Quixel won.');

        $this->snooze($ended)
            ->assertRedirect(route('users.notifications', $this->user))
            ->assertSessionHas('success', 'Auction ended notifications snoozed for 1 day.');

        $this->get(route('users.notifications', $this->user))
            ->assertOk()
            ->assertDontSee('Zorblax ended.')
            ->assertSee('Quixel won.')
            ->assertSee('Snoozed')
            ->assertSee('action="'.route('users.notifications.unsnooze', [$this->user, 'auctionEnded']).'"', false);
        $this->assertSame(1, $this->unreadCount());

        $this->get(route('users.show', $this->user))->assertOk()->assertDontSee('Zorblax ended.');
    }

    public function test_a_new_notification_of_a_snoozed_type_arrives_hidden(): void
    {
        $this->snooze($this->notification('auctionEnded'));

        $later = $this->notification('auctionEnded', 'Arrived while snoozed.');
        $other = $this->notification('auctionWon', 'Other type.');

        $this->assertNotNull($later->fresh()->snoozed_until);
        $this->assertNull($other->fresh()->snoozed_until);
        $this->get(route('users.notifications', $this->user))
            ->assertDontSee('Arrived while snoozed.')
            ->assertSee('Other type.');
    }

    // BR13 runs in the database, so it also covers the notifications created by the bid trigger
    public function test_new_bid_notifications_from_the_trigger_inherit_the_snooze(): void
    {
        $auction = Auction::factory()->withItem('Zorblax lamp')->create(['id_owner' => $this->user->id, 'start_price' => 10, 'min_increment' => 1]);
        $bidder = User::factory()->member()->create();

        Bid::create(['amount' => 10, 'id_auction' => $auction->id, 'id_bidder' => $bidder->id]);
        $this->snooze($this->user->notifications()->where('type', 'newBid')->sole());

        Bid::create(['amount' => 20, 'id_auction' => $auction->id, 'id_bidder' => User::factory()->member()->create()->id]);

        $this->assertSame(0, $this->user->notifications()->where('type', 'newBid')->notSnoozed()->count());
        $this->assertSame(2, $this->user->notifications()->where('type', 'newBid')->snoozed()->count());
    }

    public function test_notifications_come_back_when_the_snooze_ends(): void
    {
        $notification = $this->notification('auctionEnded', 'Zorblax ended.');
        $this->snooze($notification);

        // snoozed_until must stay after creation_date (CHECK), which the factory sets one hour ago
        DB::table('notification')->where('id', $notification->id)
            ->update(['snoozed_until' => DB::raw("CURRENT_TIMESTAMP - INTERVAL '30 minutes'")]);
        $later = $this->notification('auctionEnded', 'After the snooze.');

        $this->assertNull($later->fresh()->snoozed_until);
        $this->get(route('users.notifications', $this->user))
            ->assertSee('Zorblax ended.')
            ->assertSee('After the snooze.')
            ->assertDontSee('Show again');
    }

    public function test_show_again_brings_back_the_hidden_notifications(): void
    {
        $notification = $this->notification('auctionEnded', 'Zorblax ended.');
        $this->snooze($notification);

        $this->delete(route('users.notifications.unsnooze', [$this->user, 'auctionEnded']))
            ->assertRedirect(route('users.notifications', $this->user))
            ->assertSessionHas('success', 'Auction ended notifications are shown again.');

        $this->assertNull($notification->fresh()->snoozed_until);
        $this->get(route('users.notifications', $this->user))->assertSee('Zorblax ended.');
    }

    public function test_guest_and_other_users_cannot_snooze_or_unsnooze(): void
    {
        $notification = $this->notification();
        $other = User::factory()->member()->create();

        $this->patch(route('notifications.snooze', $notification), ['hours' => 1])->assertRedirect(route('login'));
        $this->actingAs($other)->patch(route('notifications.snooze', $notification), ['hours' => 1])->assertForbidden();
        $this->assertNull($notification->fresh()->snoozed_until);

        $this->snooze($notification);
        $this->flushSession()->actingAs($other)->delete(route('users.notifications.unsnooze', [$this->user, 'auctionEnded']))->assertForbidden();
        $this->assertNotNull($notification->fresh()->snoozed_until);
    }

    #[DataProvider('invalidHours')]
    public function test_invalid_durations_are_rejected(mixed $hours): void
    {
        $notification = $this->notification();

        $this->snooze($notification, $hours)->assertSessionHasErrors('hours');

        $this->assertNull($notification->fresh()->snoozed_until);
    }

    public static function invalidHours(): array
    {
        return array_map(fn ($h) => [$h], ['', '2', '-1', 'abc', '1000000']);
    }

    #[DataProvider('validHours')]
    public function test_each_duration_snoozes_for_that_many_hours(int $hours): void
    {
        $notification = $this->notification();

        $this->snooze($notification, $hours)->assertSessionHasNoErrors();

        $until = $notification->fresh()->snoozed_until;
        $this->assertEqualsWithDelta(now()->addHours($hours)->timestamp, $until->timestamp, 60);
    }

    public static function validHours(): array
    {
        return array_map(fn ($h) => [$h], array_keys(Notification::SNOOZE_OPTIONS));
    }

    public function test_an_invalid_duration_from_the_profile_shows_the_error_there(): void
    {
        $notification = $this->notification();
        $this->flushSession();

        $this->actingAs($this->user)
            ->from(route('users.show', $this->user))
            ->followingRedirects()
            ->patch(route('notifications.snooze', $notification), ['hours' => 2])
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('The selected hours is invalid.');
    }

    public function test_the_realtime_refresh_includes_the_snoozed_section_but_not_the_profile_preview(): void
    {
        $this->snooze($this->notification());

        $this->getJson(route('users.notifications', $this->user))
            ->assertOk()
            ->assertJsonPath('html', fn (string $html) => str_contains($html, 'Snoozed'));
        $this->getJson(route('users.notifications', ['user' => $this->user, 'preview' => 1]))
            ->assertOk()
            ->assertJsonPath('html', fn (string $html) => ! str_contains($html, 'Snoozed'));
    }

    public function test_unknown_type_gives_not_found(): void
    {
        $this->actingAs($this->user)
            ->delete('/users/'.$this->user->id.'/notifications/snoozes/everything')
            ->assertNotFound();
    }
}
