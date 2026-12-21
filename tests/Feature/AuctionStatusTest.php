<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// US58 / R212: seed auction 4 (user 4) is active without bids, 9 (user 7) is a draft,
// 1 (user 3) has bids, 10 (user 7) is stopped and 12 (user 8) has ended
class AuctionStatusTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->patch(route('auctions.status', 4), ['status' => 'draft'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('auction', ['id' => 4, 'status' => 'active']);
    }

    public function test_another_user_gets_403(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->patch(route('auctions.status', 4), ['status' => 'draft'])
            ->assertForbidden();

        $this->assertDatabaseHas('auction', ['id' => 4, 'status' => 'active']);
    }

    public function test_owner_moves_an_auction_to_draft_and_publishes_it_again(): void
    {
        $owner = User::findOrFail(4);

        $this->actingAs($owner)
            ->from(route('auctions.edit', 4))
            ->patch(route('auctions.status', 4), ['status' => 'draft'])
            ->assertRedirect(route('auctions.edit', 4))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('auction', ['id' => 4, 'status' => 'draft']);

        $this->actingAs($owner)
            ->from(route('auctions.edit', 4))
            ->patch(route('auctions.status', 4), ['status' => 'active'])
            ->assertRedirect(route('auctions.edit', 4))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('auction', ['id' => 4, 'status' => 'active']);
    }

    public function test_invalid_status_returns_validation_errors_and_changes_nothing(): void
    {
        foreach (['stopped', 'ended', '', 'unknown'] as $status) {
            $this->actingAs(User::findOrFail(4))
                ->patch(route('auctions.status', 4), ['status' => $status])
                ->assertSessionHasErrors('status');
        }

        $this->assertDatabaseHas('auction', ['id' => 4, 'status' => 'active']);
    }

    public function test_switching_to_draft_is_rejected_when_the_auction_has_bids(): void
    {
        // Roll back to a savepoint after the rejected UPDATE, keeping the test transaction usable.
        DB::beginTransaction();
        try {
            $this->actingAs(User::findOrFail(3))
                ->patch(route('auctions.status', 1), ['status' => 'draft'])
                ->assertSessionHasErrors(['status' => 'An auction with bids cannot be edited.']);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseHas('auction', ['id' => 1, 'status' => 'active']);
    }

    public function test_only_draft_and_active_auctions_can_change_status(): void
    {
        $this->actingAs(User::findOrFail(7))
            ->patch(route('auctions.status', 10), ['status' => 'active'])
            ->assertForbidden();
        $this->actingAs(User::findOrFail(8))
            ->patch(route('auctions.status', 12), ['status' => 'draft'])
            ->assertForbidden();

        $this->assertDatabaseHas('auction', ['id' => 10, 'status' => 'stopped']);
        $this->assertDatabaseHas('auction', ['id' => 12, 'status' => 'ended']);
    }

    public function test_a_draft_past_its_end_date_cannot_be_published(): void
    {
        DB::table('auction')->where('id', 9)->update([
            'start_date' => now()->subDays(2),
            'end_date' => now()->subDay(),
        ]);

        $this->actingAs(User::findOrFail(7))
            ->patch(route('auctions.status', 9), ['status' => 'active'])
            ->assertRedirect(route('auctions.edit', 9))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('auction', ['id' => 9, 'status' => 'draft']);
    }

    public function test_draft_card_links_to_the_edit_page_with_the_publish_button(): void
    {
        $owner = User::findOrFail(7);

        $this->actingAs($owner)
            ->get(route('auctions.myAuctions', $owner))
            ->assertOk()
            ->assertSee(route('auctions.edit', 9));

        $this->actingAs($owner)
            ->get(route('auctions.edit', 9))
            ->assertOk()
            ->assertSee(route('auctions.status', 9))
            ->assertSee('Publish auction');
    }
}
