<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

// US18 / FR.042: GET /admin/users/{id} (R502), admins only
class AdminUserDetailsTest extends TestCase
{
    use DatabaseTransactions;

    private function showAsAdmin(User $user): TestResponse
    {
        return $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.users.show', $user));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.users.show', User::factory()->member()->create()))
            ->assertRedirect(route('login'));
    }

    public function test_member_is_forbidden_even_on_their_own_account(): void
    {
        $member = User::factory()->member()->create();

        $this->actingAs($member)->get(route('admin.users.show', $member))->assertForbidden();
    }

    public function test_unknown_user_is_not_found(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.users.show', 999999))
            ->assertNotFound();
    }

    public function test_admin_sees_account_and_activity_without_secrets(): void
    {
        $user = User::factory()->member(500)->create(['google_id' => 'zqx-google-id']);
        $own = Auction::factory()->create(['title' => 'Zqx own auction', 'id_owner' => $user->id]);
        $stopped = Auction::factory()->create(['title' => 'Zqx stopped auction', 'id_owner' => $user->id, 'status' => 'stopped']);
        $other = Auction::factory()->create(['title' => 'Zqx other auction', 'id_owner' => User::factory()->member()->create()->id]);
        Bid::create(['amount' => 42, 'id_auction' => $other->id, 'id_bidder' => $user->id]);

        $this->showAsAdmin($user)
            ->assertOk()
            ->assertViewIs('admin.users.show')
            ->assertSee([$user->name, $user->email, 'Active', 'Password and Google', '500.00€', '42.00€'])
            ->assertSeeTextInOrder(['Auctions created:', '2', 'Bids placed:', '1', 'Reviews received:', '0', 'Reports submitted:', '0'])
            ->assertSee(route('auctions.show', $own))
            ->assertSee(route('auctions.show', $other))
            ->assertSee('Zqx stopped auction')
            ->assertDontSee(route('auctions.show', $stopped))
            ->assertDontSee($user->password_hash)
            ->assertDontSee('zqx-google-id');
    }

    public function test_only_the_five_latest_auctions_are_listed(): void
    {
        $user = User::factory()->member()->create();
        $auctions = Auction::factory()->count(6)->create(['id_owner' => $user->id]);

        $this->showAsAdmin($user)
            ->assertViewHas('auctions', fn ($shown) => $shown->pluck('id')->all() === $auctions->pluck('id')->reverse()->take(5)->values()->all())
            ->assertSeeTextInOrder(['Auctions created:', '6']);
    }

    public function test_blocked_google_account_is_shown(): void
    {
        $user = User::factory()->member()->create([
            'password_hash' => null,
            'google_id' => 'zqx-google-id',
            'is_blocked' => true,
        ]);

        $this->showAsAdmin($user)
            ->assertOk()
            ->assertSee('Blocked')
            ->assertSeeTextInOrder(['Sign-in method:', 'Google'])
            ->assertDontSee('Password and Google');
    }

    public function test_deleted_account_is_shown_as_deleted(): void
    {
        $user = User::factory()->member()->create();
        $this->assertTrue($user->anonymize());

        $this->showAsAdmin($user)
            ->assertOk()
            ->assertSee([User::DELETED_NAME, $user->email])
            ->assertSeeTextInOrder([User::DELETED_NAME, 'Deleted', 'Sign-in method:', 'None'])
            ->assertDontSee('Blocked');
    }

    public function test_blocked_member_named_like_a_deleted_account_is_shown_as_blocked(): void
    {
        $user = User::factory()->member()->create(['name' => User::DELETED_NAME, 'is_blocked' => true]);

        $this->showAsAdmin($user)
            ->assertOk()
            ->assertSeeTextInOrder(['Blocked', 'Sign-in method:', 'Password'])
            ->assertDontSeeText('None');

        $this->get(route('users.show', $user))->assertSee('Blocked');
    }

    public function test_the_email_of_deleted_accounts_cannot_be_used_by_a_real_account(): void
    {
        $user = User::factory()->member()->create();

        $this->actingAs($user)
            ->put(route('users.update', $user), [
                'name' => $user->name,
                'email' => "deleted_{$user->id}@DELETED.invalid",
                'current_password' => 'password',
            ])
            ->assertSessionHasErrors('email');

        $this->assertFalse($user->fresh()->isAnonymized());
    }

    public function test_admin_account_has_no_activity(): void
    {
        $this->showAsAdmin(User::factory()->admin()->create())
            ->assertOk()
            ->assertSee('Administrator')
            ->assertDontSee('Auctions created');
    }

    public function test_user_list_links_to_the_details(): void
    {
        $user = User::factory()->member()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.users.index'))
            ->assertSee('href="'.route('admin.users.show', $user).'"', false);
    }
}
