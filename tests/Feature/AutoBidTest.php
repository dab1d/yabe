<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\AutoBid;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// US47: every test gets its own owner and auction (start price 100, increment 10).
class AutoBidTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    private Auction $auction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->member()->create();
        $this->auction = Auction::factory()->create(['start_price' => 100, 'min_increment' => 10, 'id_owner' => $this->owner->id]);
    }

    // AuthenticateSession (bootstrap/app.php) logs out a user whose password hash isn't the one the session kept, so every switch starts a fresh session
    public function actingAs(Authenticatable $user, $guard = null)
    {
        return parent::actingAs($user, $guard)->flushSession();
    }

    private function setAutoBid(User $user, mixed $max, ?Auction $auction = null)
    {
        return $this->actingAs($user)->put(route('auctions.auto-bid.update', $auction ?? $this->auction), ['max_amount' => $max]);
    }

    private function bid(User $user, mixed $amount)
    {
        return $this->actingAs($user)->post(route('auctions.bid', $this->auction), ['amount' => $amount]);
    }

    private function amountsBy(User $user): array
    {
        return $this->auction->bids()->where('id_bidder', $user->id)->orderBy('id')->pluck('amount')->map(fn ($a) => (float) $a)->all();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->put(route('auctions.auto-bid.update', $this->auction), ['max_amount' => 150])->assertRedirect(route('login'));
        $this->delete(route('auctions.auto-bid.destroy', $this->auction))->assertRedirect(route('login'));
    }

    public function test_setting_an_auto_bid_bids_right_away_and_a_second_put_updates_it(): void
    {
        $user = User::factory()->member()->create();

        $this->setAutoBid($user, 150)->assertRedirect(route('auctions.show', $this->auction))->assertSessionHas('success');
        $this->setAutoBid($user, 200)->assertSessionHas('success');

        $this->assertSame(1, $this->auction->autoBids()->count());
        $this->assertDatabaseHas('auto_bid', ['id_user' => $user->id, 'id_auction' => $this->auction->id, 'max_amount' => 200, 'is_active' => true]);
        $this->assertSame([100.0], $this->amountsBy($user));
        $this->actingAs($user)->get(route('auctions.show', $this->auction))->assertSee('Your max: 200.00€');
    }

    #[DataProvider('invalidMaxAmounts')]
    public function test_invalid_max_amounts_are_rejected(string $max): void
    {
        $this->setAutoBid(User::factory()->member()->create(), $max)->assertSessionHasErrors('max_amount');

        $this->assertSame(0, $this->auction->autoBids()->count());
    }

    public static function invalidMaxAmounts(): array
    {
        return array_map(fn ($a) => [$a], ['', '-5', 'abc', '99', '150.555']);
    }

    public function test_removing_deletes_only_your_own_auto_bid_and_keeps_its_bids(): void
    {
        $user = User::factory()->member()->create();
        $this->setAutoBid($user, 150);

        $this->actingAs(User::factory()->member()->create())->delete(route('auctions.auto-bid.destroy', $this->auction))->assertNotFound();
        $this->actingAs($user)->delete(route('auctions.auto-bid.destroy', $this->auction))->assertSessionHas('success');

        $this->assertDatabaseMissing('auto_bid', ['id_user' => $user->id, 'id_auction' => $this->auction->id]);
        $this->assertSame([100.0], $this->amountsBy($user));
    }

    public function test_auto_bid_answers_each_bid_up_to_its_max_and_never_above(): void
    {
        [$auto, $manual] = User::factory()->member()->count(2)->create()->all();
        $this->setAutoBid($auto, 150);

        foreach ([110, 130, 150] as $amount) {
            $this->bid($manual, $amount)->assertSessionHas('success');
        }

        $this->assertSame([100.0, 120.0, 140.0], $this->amountsBy($auto));
        $this->assertSame($manual->id, $this->auction->highestBid()->first()->id_bidder);

        // 160 is above its max, so it stops and its owner sees why
        $this->assertDatabaseHas('auto_bid', ['id_user' => $auto->id, 'id_auction' => $this->auction->id, 'is_active' => false]);
        $this->actingAs($auto)->get(route('auctions.show', $this->auction))
            ->assertSee('Your auto-bid of 150.00€ was outbid.')
            ->assertDontSee('Your max:');
    }

    public function test_auto_bid_stops_below_buy_now_and_explains_how_to_continue(): void
    {
        $this->auction->update(['buy_now_price' => 135]);
        [$auto, $manual] = User::factory()->member()->count(2)->create()->all();
        $this->setAutoBid($auto, 300)->assertSessionHas('success');

        $this->bid($manual, 110)->assertSessionHas('success');
        $this->bid($manual, 130)->assertSessionHas('success');

        $this->assertSame([100.0, 120.0], $this->amountsBy($auto));
        $this->assertDatabaseHas('auto_bid', [
            'id_user' => $auto->id,
            'id_auction' => $this->auction->id,
            'is_active' => false,
        ]);
        $this->actingAs($auto)->get(route('auctions.show', $this->auction))
            ->assertSee('Your auto-bid stopped because the next bid would reach the Buy Now price.')
            ->assertSee('Use Buy Now to purchase the item.');
    }

    // shape: the first user's max, the second user's max, then the bids each one ends up with
    #[DataProvider('contests')]
    public function test_two_auto_bids_settle_in_one_go(int $firstMax, int $secondMax, array $firstBids, array $secondBids): void
    {
        [$first, $second] = User::factory()->member()->count(2)->create()->all();

        $this->setAutoBid($first, $firstMax);
        $this->setAutoBid($second, $secondMax);

        $this->assertSame([$firstBids, $secondBids], [$this->amountsBy($first), $this->amountsBy($second)]);
    }

    public static function contests(): array
    {
        return [
            'higher max wins at the other max plus the increment' => [150, 200, [100.0], [160.0]],
            'a leader with the higher max answers once' => [200, 150, [100.0, 160.0], [150.0]],
            'on equal maxes the first one wins' => [150, 150, [100.0, 150.0], [140.0]],
        ];
    }

    public function test_auto_bid_stops_where_the_credit_ends_and_blocked_users_never_bid(): void
    {
        $auto = User::factory()->member(300)->create();
        AutoBid::factory()->create(['id_user' => $auto->id, 'id_auction' => $this->auction->id, 'max_amount' => 250]);
        // another auction holds 170 of the 300, so only 130 is left for this one
        Auction::factory()->create()->bids()->create(['amount' => 170, 'id_bidder' => $auto->id]);
        $blocked = AutoBid::factory()->create(['id_auction' => $this->auction->id, 'max_amount' => 300])->user;
        $blocked->update(['is_blocked' => true]);

        $manual = User::factory()->member()->create();
        foreach ([100, 120, 140] as $amount) {
            $this->bid($manual, $amount)->assertSessionHas('success');
        }

        $this->assertSame([110.0, 130.0], $this->amountsBy($auto));
        $this->assertSame([], $this->amountsBy($blocked));

        // the max (250) still covers the next bid (150) but the free credit (130) doesn't, so it stops too
        $this->assertDatabaseHas('auto_bid', ['id_user' => $auto->id, 'id_auction' => $this->auction->id, 'is_active' => false]);
        $this->actingAs($auto)->get(route('auctions.show', $this->auction))->assertDontSee('Your max:');
    }

    public function test_owner_admin_closed_auctions_and_missing_credit_are_refused(): void
    {
        $member = User::factory()->member(100)->create();

        $this->setAutoBid($this->owner, 150)->assertForbidden();
        $this->setAutoBid(User::factory()->admin()->create(), 150)->assertForbidden();
        $this->setAutoBid($member, 150, Auction::factory()->create(['status' => 'stopped']))->assertNotFound();
        $this->setAutoBid($member, 50, Auction::factory()->create(['status' => 'ended']))
            ->assertSessionHasErrors(['max_amount' => 'Auto-bids can only be set on active auctions that have not ended.']);
        $this->assertSame(0, $this->auction->autoBids()->count());

        // BR07: the trigger rejects it, so roll back to a savepoint to keep the test transaction usable
        $connection = $this->auction->getConnection();
        $connection->beginTransaction();
        $this->setAutoBid($member, 500)->assertSessionHasErrors(['max_amount' => 'Insufficient credit balance to activate this auto bid.']);
        $connection->rollBack();
    }
}
