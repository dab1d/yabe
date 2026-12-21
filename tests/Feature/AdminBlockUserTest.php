<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Session\Middleware\AuthenticateSession;
use Tests\TestCase;

class AdminBlockUserTest extends TestCase
{
    use DatabaseTransactions;

    private function block(User $actor, User $target)
    {
        return $this->flushSession()->actingAs($actor)->post(route('admin.users.block', $target));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $target = User::factory()->member()->create();

        $this->post(route('admin.users.block', $target))->assertRedirect(route('login'));

        $this->assertFalse($target->fresh()->is_blocked);
    }

    public function test_non_admin_user_is_forbidden(): void
    {
        $target = User::factory()->member()->create();
        $member = User::factory()->member()->create();

        $this->block($member, $target)->assertForbidden();

        $this->assertFalse($target->fresh()->is_blocked);
    }

    public function test_admin_blocks_an_account_and_the_database_is_updated(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->member()->create();

        $this->block($admin, $target)
            ->assertRedirect(route('users.show', $target))
            ->assertSessionHas('success');

        $this->assertTrue($target->fresh()->is_blocked);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_blocking_an_already_blocked_account_returns_an_error_and_changes_nothing(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->member()->create(['is_blocked' => true]);

        $this->block($admin, $target)
            ->assertRedirect(route('users.show', $target))
            ->assertSessionHasErrors('block');

        $this->assertTrue($target->fresh()->is_blocked);
    }

    public function test_an_admin_cannot_block_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->block($admin, $admin)
            ->assertRedirect(route('users.show', $admin))
            ->assertSessionHasErrors('block');

        $this->assertFalse($admin->fresh()->is_blocked);
    }

    public function test_blocked_user_cannot_bid_or_create_auctions(): void
    {
        $owner = User::factory()->member()->create();
        $auction = Auction::factory()->withItem('Zorblax lamp')->create([
            'start_price' => 100,
            'min_increment' => 10,
            'id_owner' => $owner->id,
        ]);
        $blocked = User::factory()->member()->create(['is_blocked' => true]);

        $this->actingAs($blocked)
            ->post(route('auctions.bid', $auction), ['amount' => '100.00'])
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->assertDatabaseMissing('bid', [
            'id_auction' => $auction->id,
            'id_bidder' => $blocked->id,
        ]);

        $this->actingAs($blocked)
            ->get(route('auctions.create'))
            ->assertRedirect(route('login'));
        $this->actingAs($blocked)
            ->post(route('auctions.store'))
            ->assertRedirect(route('login'));

        $this->assertSame(0, $blocked->auctions()->count());
    }

    public function test_blocked_user_is_logged_out_on_any_web_route(): void
    {
        $blocked = User::factory()->member()->create(['is_blocked' => true]);

        $this->actingAs($blocked)
            ->get(route('about'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_blocking_ends_an_open_session_on_the_next_request(): void
    {
        $member = User::factory()->member()->create();
        $admin = User::factory()->admin()->create();

        $this->post(route('login'), ['email' => $member->email, 'password' => 'password']);
        $this->get(route('auctions.create'))->assertOk();

        $this->withoutMiddleware(AuthenticateSession::class)
            ->actingAs($admin)
            ->post(route('admin.users.block', $member))
            ->assertSessionHas('success');
        $this->assertTrue($member->fresh()->is_blocked);

        $this->app['auth']->forgetGuards();
        $this->get(route('auctions.create'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_block_button_is_only_shown_to_admins(): void
    {
        $target = User::factory()->member()->create();
        $blockUrl = route('admin.users.block', $target);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('users.show', $target))
            ->assertSee($blockUrl, false)
            ->assertSee('Block account');

        $this->flushSession()->actingAs(User::factory()->member()->create())
            ->get(route('users.show', $target))
            ->assertDontSee($blockUrl, false)
            ->assertDontSee('Block account');
    }
}
