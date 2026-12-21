<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Every test gets its own owner and auction (start price 100, increment 10), so seeded data doesn't matter.
class AuctionBidTest extends TestCase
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

    private function bid(User $user, mixed $amount, ?Auction $auction = null)
    {
        // AuthenticateSession logs out a session that still holds the previous user's password hash
        $this->flushSession();

        return $this->actingAs($user)
            ->post(route('auctions.bid', $auction ?? $this->auction), ['amount' => $amount]);
    }

    private function rejectedBid(User $user, mixed $amount, ?Auction $auction = null)
    {
        // Roll back to a savepoint after the rejected INSERT, keeping the test transaction usable.
        DB::beginTransaction();
        try {
            return $this->bid($user, $amount, $auction);
        } finally {
            DB::rollBack();
        }
    }

    // Saves a bid straight in the database (the triggers still check it)
    private function existingBid(User $bidder, float $amount): Bid
    {
        return Bid::create(['amount' => $amount, 'id_auction' => $this->auction->id, 'id_bidder' => $bidder->id]);
    }

    private function setAuctionWindow(int $minutesSinceStart, int $minutesUntilEnd): void
    {
        DB::table('auction')->where('id', $this->auction->id)->update([
            'start_date' => DB::raw("CURRENT_TIMESTAMP - INTERVAL '{$minutesSinceStart} minutes'"),
            'end_date' => DB::raw("CURRENT_TIMESTAMP + INTERVAL '{$minutesUntilEnd} minutes'"),
        ]);
    }

    // R202: guest sees the details and a login link, a member sees the form with the minimum bid, a missing auction gives 404
    public function test_auction_page(): void
    {
        $bidder = User::factory()->member()->create(['name' => 'Quixelmop Bidder']);
        $this->existingBid($bidder, 100);

        $this->get(route('auctions.show', $this->auction))
            ->assertOk()
            ->assertSee('Zorblax auction')
            ->assertSee('Zorblax lamp')
            ->assertSee('100.00€ by Quixelmop Bidder')
            ->assertSee(route('login'))
            ->assertDontSee('name="amount"', false);

        $this->actingAs(User::factory()->member()->create())
            ->get(route('auctions.show', $this->auction))
            ->assertSee(route('auctions.bid', $this->auction))
            ->assertSee('Minimum bid: 110.00€');

        $this->get('/auctions/99999')->assertNotFound();
    }

    public function test_member_sees_bid_amount_help(): void
    {
        $this->actingAs(User::factory()->member()->create())
            ->get(route('auctions.show', $this->auction))
            ->assertOk()
            ->assertSee('name="amount"', false)
            ->assertSee('placeholder="e.g. 100.00"', false)
            ->assertSee('id="amount-hint"', false)
            ->assertSee('Enter a bid of at least €100.00.');
    }

    // R301: guest is sent to the login page and no bid is saved
    public function test_guest_is_redirected_to_login(): void
    {
        $this->post(route('auctions.bid', $this->auction), ['amount' => 100])
            ->assertRedirect(route('login'));

        $this->assertSame(0, $this->auction->bids()->count());
    }

    // R301: a valid bid is saved, shows a success message and notifies the owner
    public function test_valid_bid_is_saved(): void
    {
        $bidder = User::factory()->member()->create();

        $this->bid($bidder, '100.50')
            ->assertRedirect(route('auctions.show', $this->auction))
            ->assertSessionHas('success');

        $bid = $this->auction->bids()->sole();
        $this->assertSame([$bidder->id, '100.50'], [$bid->id_bidder, $bid->amount]);
        $this->assertDatabaseHas('bid_notification', ['id_bid' => $bid->id]);
    }

    // BR.104: a bid in the last 15 minutes extends the deadline by 30 minutes
    public function test_bid_at_the_fifteen_minute_boundary_extends_and_displays_the_new_deadline(): void
    {
        $this->setAuctionWindow(95, 15);
        $previousEnd = $this->auction->refresh()->end_date;

        $this->bid(User::factory()->member()->create(), 100)
            ->assertRedirect(route('auctions.show', $this->auction))
            ->assertSessionHas('success');

        $this->auction->refresh();
        $this->assertSame($previousEnd->addMinutes(30)->getTimestamp(), $this->auction->end_date->getTimestamp());
        $this->assertSame(1, (int) $this->auction->extension_count);

        $page = $this->get(route('auctions.show', $this->auction))
            ->assertOk()
            ->assertSee($this->auction->end_date->toDayDateTimeString());
        // text only, so the check doesn't depend on the <dt>/<dd> markup
        $this->assertMatchesRegularExpression('/Time extensions:\s*1\b/', strip_tags($page->getContent()));
    }

    public function test_every_last_window_bid_extends_by_thirty_minutes_and_the_extended_auction_leaves_the_window(): void
    {
        foreach ([1, 2] as $count) {
            $this->setAuctionWindow(1000, 1);
            $previousEnd = $this->auction->refresh()->end_date;

            $this->bid(User::factory()->member()->create(), 100 + (10 * $count))->assertSessionHas('success');

            $this->auction->refresh();
            $this->assertSame($previousEnd->addMinutes(30)->getTimestamp(), $this->auction->end_date->getTimestamp());
            $this->assertSame($count, (int) $this->auction->extension_count);
        }

        // 31 minutes left now: the next bid is outside the window
        $previousEnd = $this->auction->end_date;
        $this->bid(User::factory()->member()->create(), 200)->assertSessionHas('success');

        $this->auction->refresh();
        $this->assertSame($previousEnd->getTimestamp(), $this->auction->end_date->getTimestamp());
        $this->assertSame(2, (int) $this->auction->extension_count);
    }

    public function test_bid_outside_the_last_fifteen_minutes_does_not_extend_the_auction(): void
    {
        $this->setAuctionWindow(95, 16);
        $previousEnd = $this->auction->refresh()->end_date;

        $this->bid(User::factory()->member()->create(), 100)
            ->assertRedirect(route('auctions.show', $this->auction))
            ->assertSessionHas('success');

        $this->auction->refresh();
        $this->assertSame($previousEnd->getTimestamp(), $this->auction->end_date->getTimestamp());
        $this->assertSame(0, (int) $this->auction->extension_count);
    }

    // R301: missing, negative, zero, non-numeric or 3-decimal amounts give a validation error
    #[DataProvider('invalidAmounts')]
    public function test_invalid_amounts_are_rejected(string $amount): void
    {
        $this->bid(User::factory()->member()->create(), $amount)->assertSessionHasErrors('amount');

        $this->assertSame(0, $this->auction->bids()->count());
    }

    public static function invalidAmounts(): array
    {
        return array_map(fn ($a) => [$a], ['', '-5', '0', 'abc', '100.555']);
    }

    // BR04 + BR07: the trigger rejects low bids, outbidding yourself and bids above the balance
    #[DataProvider('brokenRules')]
    public function test_bids_breaking_rules_are_rejected(bool $hasBid, bool $isTopBidder, float $balance, float $amount, string $message): void
    {
        $bidder = User::factory()->member($balance)->create();
        if ($hasBid) {
            $this->existingBid($isTopBidder ? $bidder : User::factory()->member()->create(), 100);
        }

        $this->rejectedBid($bidder, $amount)->assertSessionHasErrors(['amount' => $message]);

        $this->assertSame($hasBid ? 1 : 0, $this->auction->bids()->count());
    }

    public static function brokenRules(): array
    {
        return [
            'below the start price' => [false, false, 1000, 99, 'The first bid must be at least the start price.'],
            'below the increment' => [true, false, 1000, 109.99, 'A bid must exceed the highest bid by at least the minimum increment.'],
            'already the highest bidder' => [true, true, 1000, 200, 'You are already the highest bidder.'],
            'not enough credit' => [false, false, 50, 100, 'Insufficient available credit balance to place this bid.'],
        ];
    }

    // BR01: the owner and an admin get 403 and no bid is saved
    #[DataProvider('forbiddenUsers')]
    public function test_owner_and_admin_cannot_bid(string $who): void
    {
        $user = $who === 'owner' ? $this->owner : User::factory()->admin()->create();

        $this->bid($user, 100)->assertForbidden();

        $this->assertSame(0, $this->auction->bids()->count());
    }

    public static function forbiddenUsers(): array
    {
        return ['owner' => ['owner'], 'admin' => ['admin']];
    }

    // BR04: an ended auction rejects the bid, draft and stopped auctions give 404
    #[DataProvider('closedStatuses')]
    public function test_closed_auctions_reject_bids(string $status): void
    {
        $closed = Auction::factory()->create(['status' => $status, 'id_owner' => $this->owner->id]);

        $response = $this->rejectedBid(User::factory()->member()->create(), 100, $closed);

        $status === 'ended'
            ? $response->assertSessionHasErrors(['amount' => 'Bids can only be placed on active auctions that have not ended.'])
            : $response->assertNotFound();
        $this->assertSame(0, $closed->bids()->count());
    }

    public static function closedStatuses(): array
    {
        return ['ended' => ['ended'], 'draft' => ['draft'], 'stopped' => ['stopped']];
    }
}
