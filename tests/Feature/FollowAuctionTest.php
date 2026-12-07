<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FollowAuctionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post(route('auctions.follow', 2))->assertRedirect(route('login'));
        $this->delete(route('auctions.unfollow', 2))->assertRedirect(route('login'));
        $this->get(route('users.followedAuctions', 4))->assertRedirect(route('login'));
    }

    public function test_member_can_follow_and_unfollow_an_auction(): void
    {
        $user = User::findOrFail(6);
        $this->assertDatabaseMissing('follow_auction', ['id_user' => 6, 'id_auction' => 3]);

        $this->actingAs($user)
            ->post(route('auctions.follow', 3))
            ->assertRedirect(route('auctions.show', 3));

        $this->assertDatabaseHas('follow_auction', ['id_user' => 6, 'id_auction' => 3]);

        $this->actingAs($user)
            ->delete(route('auctions.unfollow', 3))
            ->assertRedirect(route('auctions.show', 3));

        $this->assertDatabaseMissing('follow_auction', ['id_user' => 6, 'id_auction' => 3]);
    }

    public function test_following_twice_does_not_duplicate_the_row(): void
    {
        $user = User::findOrFail(5);
        $this->actingAs($user)
            ->post(route('auctions.follow', 1))
            ->assertRedirect(route('auctions.show', 1));

        $this->assertSame(1, DB::table('follow_auction')->where(['id_user' => 5, 'id_auction' => 1])->count());
    }

    public function test_member_cannot_unfollow_an_auction_they_do_not_follow(): void
    {
        $this->actingAs(User::findOrFail(6))
            ->delete(route('auctions.unfollow', 3))
            ->assertForbidden();
    }

    public function test_owner_and_admin_cannot_follow(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->post(route('auctions.follow', 1))
            ->assertForbidden();

        $this->actingAs(User::findOrFail(1))
            ->post(route('auctions.follow', 2))
            ->assertForbidden();
    }

    public function test_non_public_auction_cannot_be_followed(): void
    {
        $this->actingAs(User::findOrFail(5))
            ->post(route('auctions.follow', 9))
            ->assertForbidden();

        $this->actingAs(User::findOrFail(5))
            ->post(route('auctions.follow', 10))
            ->assertForbidden();
    }

    public function test_follow_button_reflects_whether_the_user_follows(): void
    {
        $this->actingAs(User::findOrFail(5))
            ->get(route('auctions.show', 1))
            ->assertSee('Unfollow auction')
            ->assertSee(route('auctions.unfollow', 1));

        $this->actingAs(User::findOrFail(4))
            ->get(route('auctions.show', 1))
            ->assertSee('Follow auction')
            ->assertSee(route('auctions.follow', 1));

        $this->actingAs(User::findOrFail(3))
            ->get(route('auctions.show', 1))
            ->assertDontSee('Follow auction')
            ->assertDontSee('Unfollow auction');

        $this->get(route('auctions.show', 1))
            ->assertDontSee('Follow auction')
            ->assertDontSee('Unfollow auction');
    }

    public function test_followed_auctions_page_lists_only_the_owners_followed_auctions(): void
    {
        $this->actingAs(User::findOrFail(5))
            ->get(route('users.followedAuctions', 5))
            ->assertOk()
            ->assertViewIs('auctions.list')
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [1])
            ->assertSee('Seiko Presage Automatic')
            ->assertDontSee('Custom Gaming PC RTX 3070');
    }

    public function test_another_user_cannot_view_followed_auctions(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->get(route('users.followedAuctions', 5))
            ->assertForbidden();
    }

    public function test_user_without_followed_auctions_sees_empty_message(): void
    {
        $this->actingAs(User::findOrFail(9))
            ->get(route('users.followedAuctions', 9))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty())
            ->assertSee('You are not following any auctions yet.');
    }

    public function test_navbar_links_to_followed_auctions_for_members_only(): void
    {
        $this->get(route('home'))->assertDontSee(route('users.followedAuctions', 5));

        $this->actingAs(User::findOrFail(5))
            ->get(route('home'))
            ->assertSee(route('users.followedAuctions', 5));

        $this->actingAs(User::findOrFail(1))
            ->get(route('home'))
            ->assertDontSee(route('users.followedAuctions', 1));
    }
}
