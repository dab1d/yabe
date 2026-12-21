<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReviewAuctionTest extends TestCase
{
    use DatabaseTransactions;

    private function submit(int $auctionId, int $rating = 5, ?string $comment = 'Great purchase.')
    {
        return $this->post(route('auctions.reviews.store', $auctionId), [
            'rating' => $rating,
            'comment' => $comment,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->submit(8)->assertRedirect(route('login'));

        $this->assertDatabaseMissing('review', ['id_author' => 3, 'id_auction' => 8]);
    }

    public function test_bidder_can_review_an_ended_auction(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->submit(8, 5, 'Exactly as described.')
            ->assertRedirect(route('auctions.show', 8))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('review', [
            'id_author' => 3,
            'id_auction' => 8,
            'rating' => 5,
            'comment' => 'Exactly as described.',
        ]);
    }

    public function test_invalid_review_data_returns_errors_without_changes(): void
    {
        $before = DB::table('review')->count();

        $this->actingAs(User::findOrFail(3))
            ->from(route('auctions.show', 8))
            ->post(route('auctions.reviews.store', 8), [
                'rating' => 6,
                'comment' => ['not', 'a', 'string'],
            ])
            ->assertRedirect(route('auctions.show', 8))
            ->assertSessionHasErrors(['rating', 'comment']);

        $this->assertSame($before, DB::table('review')->count());
    }

    public function test_comment_has_a_maximum_length(): void
    {
        $before = DB::table('review')->count();

        $this->actingAs(User::findOrFail(3))
            ->from(route('auctions.show', 8))
            ->submit(8, 5, str_repeat('a', 2001))
            ->assertRedirect(route('auctions.show', 8))
            ->assertSessionHasErrors('comment');

        $this->assertSame($before, DB::table('review')->count());
    }

    public function test_missing_comment_is_stored_as_an_empty_string(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->submit(8, 4, null)
            ->assertRedirect(route('auctions.show', 8))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('review', [
            'id_author' => 3,
            'id_auction' => 8,
            'comment' => '',
        ]);
    }

    public function test_owner_cannot_review_their_own_auction(): void
    {
        $this->actingAs(User::findOrFail(6))
            ->submit(8)
            ->assertForbidden();

        $this->assertDatabaseMissing('review', ['id_author' => 6, 'id_auction' => 8]);
    }

    public function test_review_is_rejected_before_an_auction_ends(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->submit(1)
            ->assertForbidden();

        $this->assertDatabaseMissing('review', ['id_author' => 4, 'id_auction' => 1]);
    }

    public function test_review_is_rejected_when_the_user_never_bid_on_the_auction(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->submit(8)
            ->assertForbidden();

        $this->assertDatabaseMissing('review', ['id_author' => 4, 'id_auction' => 8]);
    }

    public function test_existing_review_cannot_be_submitted_twice(): void
    {
        $this->actingAs(User::findOrFail(5))
            ->submit(8)
            ->assertForbidden();

        $this->assertSame(1, DB::table('review')->where([
            'id_author' => 5,
            'id_auction' => 8,
        ])->count());
    }

    public function test_admin_cannot_review_an_auction(): void
    {
        $this->actingAs(User::findOrFail(1))
            ->submit(8)
            ->assertForbidden();

        $this->assertDatabaseMissing('review', ['id_author' => 1, 'id_auction' => 8]);
    }

    public function test_review_form_is_only_shown_to_eligible_bidders(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->get(route('auctions.show', 8))
            ->assertOk()
            ->assertSee('Rate this seller')
            ->assertSee(route('auctions.reviews.store', 8))
            ->assertSee('placeholder="1 to 5"', false)
            ->assertSee('placeholder="Share your feedback"', false);

        $this->actingAs(User::findOrFail(6))
            ->get(route('auctions.show', 8))
            ->assertDontSee('Rate this seller');
    }
}
