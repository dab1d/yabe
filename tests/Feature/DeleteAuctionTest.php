<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DeleteAuctionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->delete(route('auctions.destroy', ['auction' => 2]))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('auction', ['id' => 2]);
    }

    public function test_another_user_gets_403(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->delete(route('auctions.destroy', ['auction' => 2]))
            ->assertForbidden();

        $this->assertDatabaseHas('auction', ['id' => 2]);
    }

    public function test_owner_deletes_auction_without_bids(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->delete(route('auctions.destroy', ['auction' => 4]))
            ->assertRedirect(route('home'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('auction', ['id' => 4]);
        $this->assertDatabaseMissing('item', ['id_auction' => 4]);
    }

    public function test_auction_with_bids_is_not_deleted(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->delete(route('auctions.destroy', ['auction' => 1]))
            ->assertForbidden();

        $this->assertDatabaseHas('auction', ['id' => 1]);
        $this->assertDatabaseHas('bid', ['id_auction' => 1]);
    }

    // TRAN01: reports used to block the delete with a foreign key error (500); now they stay for the admins
    public function test_reported_auction_without_bids_can_be_deleted_and_keeps_its_reports(): void
    {
        $owner = User::factory()->member()->create();
        $auction = Auction::factory()->create(['id_owner' => $owner->id]);
        $report = Report::query()->create(['reason' => 'Looks fake.', 'id_author' => 4, 'id_auction' => $auction->id]);

        $this->actingAs($owner)
            ->delete(route('auctions.destroy', $auction))
            ->assertRedirect(route('home'));

        $this->assertDatabaseMissing('auction', ['id' => $auction->id]);
        $this->assertDatabaseHas('report', ['id' => $report->id, 'id_auction' => null, 'status' => 'pending']);

        $this->flushSession()
            ->actingAs(User::factory()->admin()->create())
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Deleted auction')
            ->assertSee('Looks fake.');
    }
}
