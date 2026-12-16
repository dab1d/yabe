<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminUnblockUserTest extends TestCase
{
    use DatabaseTransactions;

    private function unblock(User $actor, User $target)
    {
        return $this->flushSession()->actingAs($actor)->delete(route('admin.users.unblock', $target));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $target = User::factory()->member()->create(['is_blocked' => true]);

        $this->delete(route('admin.users.unblock', $target))->assertRedirect(route('login'));

        $this->assertTrue($target->fresh()->is_blocked);
    }

    public function test_non_admin_user_is_forbidden(): void
    {
        $target = User::factory()->member()->create(['is_blocked' => true]);
        $member = User::factory()->member()->create();

        $this->unblock($member, $target)->assertForbidden();

        $this->assertTrue($target->fresh()->is_blocked);
    }

    public function test_admin_unblocks_an_account_and_the_database_is_updated(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->member()->create(['is_blocked' => true]);

        $this->unblock($admin, $target)
            ->assertRedirect(route('users.show', $target))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $target->id, 'is_blocked' => false]);
    }

    public function test_unblocking_an_account_that_is_not_blocked_returns_an_error_and_changes_nothing(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->member()->create();

        $this->unblock($admin, $target)
            ->assertRedirect(route('users.show', $target))
            ->assertSessionHasErrors('block');

        $this->assertFalse($target->fresh()->is_blocked);
    }

    public function test_deleted_accounts_cannot_be_unblocked(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->member()->create();
        $this->assertTrue($target->anonymize());

        $this->unblock($admin, $target)
            ->assertRedirect(route('users.show', $target))
            ->assertSessionHasErrors('block');

        $this->assertTrue($target->fresh()->is_blocked);
    }

    public function test_unknown_user_returns_not_found(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->delete(route('admin.users.unblock', 999999999))->assertNotFound();
    }

    public function test_unblocked_user_can_sign_in_again(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create(['is_blocked' => true]);
        $credentials = ['email' => $member->email, 'password' => 'password'];

        $this->post(route('login'), $credentials)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->unblock($admin, $member)->assertSessionHas('success');
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        $this->post(route('login'), $credentials)->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($member);
        $this->get(route('auctions.create'))->assertOk();
    }

    public function test_profile_shows_unblock_for_blocked_accounts_and_block_for_the_others(): void
    {
        $admin = User::factory()->admin()->create();
        $blocked = User::factory()->member()->create(['is_blocked' => true]);
        $active = User::factory()->member()->create();

        $this->actingAs($admin)->get(route('users.show', $blocked))
            ->assertSee(route('admin.users.unblock', $blocked), false)
            ->assertSee('Unblock account')
            ->assertDontSee('Block account');

        $this->actingAs($admin)->get(route('users.show', $active))
            ->assertSee('Block account')
            ->assertDontSee('Unblock account');

        $this->flushSession()->actingAs(User::factory()->member()->create())
            ->get(route('users.show', $blocked))
            ->assertDontSee('Unblock account');
    }
}
