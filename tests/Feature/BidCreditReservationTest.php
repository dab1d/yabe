<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BidCreditReservationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_bids_cannot_commit_the_same_credit_twice_and_being_outbid_frees_it(): void
    {
        $bidder = User::factory()->member(100)->create();
        $other = User::factory()->member(100)->create();
        [$first, $second] = Auction::factory()->count(2)->create()->all();

        $this->bid($first, $bidder, 70);
        try {
            DB::transaction(fn () => $this->bid($second, $bidder, 60));
            $this->fail('The second bid should have been rejected.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Insufficient available credit balance', $e->getMessage());
        }
        $this->assertSame(0, $second->bids()->count());

        $this->bid($first, $other, 71);
        $this->bid($second, $bidder, 100);
        $this->assertBalance($bidder, 100, 100);
    }

    public function test_the_database_rejects_another_bid_from_the_leader_without_changing_the_reservation(): void
    {
        $bidder = User::factory()->member(100)->create();
        $auction = Auction::factory()->create();
        $this->bid($auction, $bidder, 70);

        try {
            DB::transaction(fn () => $this->bid($auction, $bidder, 80));
            $this->fail('The leader should not be able to bid again.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('You are already the highest bidder.', $e->getMessage());
        }

        $this->assertSame(1, $auction->bids()->count());
        $this->assertBalance($bidder, 100, 70);
    }

    public function test_withdrawal_cannot_spend_reserved_credit_and_stopping_releases_it(): void
    {
        $bidder = User::factory()->member(100)->create();
        $auction = Auction::factory()->create();
        $this->bid($auction, $bidder, 70);

        try {
            DB::transaction(fn () => $this->withdraw($bidder, 31));
            $this->fail('The withdrawal should have been rejected.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Insufficient available funds', $e->getMessage());
        }

        $this->withdraw($bidder, 30);
        $this->assertBalance($bidder, 70, 70);
        $auction->forceFill(['status' => 'stopped'])->save();
        $this->withdraw($bidder, 70);
        $this->assertBalance($bidder, 0, 0);
    }

    public function test_closing_releases_bids_below_reserve_and_charges_the_winning_bid(): void
    {
        $bidder = User::factory()->member(100)->create();
        $noWinner = Auction::factory()->create(['reserve_price' => 50]);
        $winner = Auction::factory()->create();
        $this->bid($noWinner, $bidder, 30);
        $winningBid = $this->bid($winner, $bidder, 70);

        $noWinner->forceFill(['status' => 'ended'])->save();
        $winner->forceFill(['status' => 'ended'])->save();
        $this->assertNull($noWinner->fresh()->id_winning_bid);
        $this->assertSame($winningBid->id, $winner->fresh()->id_winning_bid);
        $this->assertBalance($bidder, 30, 0);
        $this->assertTrue($bidder->anonymize());
        $transaction = DB::table('transaction')->where('id_user', $bidder->id)->sole();
        $this->assertDatabaseHas('payment', [
            'id_transaction' => $transaction->id,
            'id_auction' => $winner->id,
        ]);
    }

    private function bid(Auction $auction, User $bidder, int $amount): Bid
    {
        return $auction->bids()->create(['amount' => $amount, 'id_bidder' => $bidder->id]);
    }

    private function transaction(User $user, int $amount): int
    {
        return DB::table('transaction')->insertGetId(['id_user' => $user->id, 'amount' => $amount]);
    }

    private function withdraw(User $user, int $amount): void
    {
        DB::table('withdrawal')->insert(['id_transaction' => $this->transaction($user, $amount)]);
    }

    private function assertBalance(User $user, int $total, int $reserved): void
    {
        $this->assertDatabaseHas('authenticated_user', [
            'id_user' => $user->id,
            'credit_balance' => $total,
            'reserved_balance' => $reserved,
        ]);
    }
}
