<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// M05: GET /admin is for admins only (UserPolicy::admin)
class AdminAreaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.index'))->assertRedirect(route('login'));
    }

    public function test_member_is_forbidden(): void
    {
        $this->actingAs(User::factory()->member()->create())
            ->get(route('admin.index'))
            ->assertForbidden();
    }

    public function test_admin_sees_the_admin_area(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.index'))
            ->assertOk()
            ->assertViewIs('admin.index')
            ->assertSeeInOrder(['Find users', 'Create admin account', 'Manage auctions'])
            ->assertSee('href="'.route('admin.users.index').'"', false)
            ->assertSee('href="'.route('admin.users.create').'"', false);
    }

    public function test_admin_can_reach_member_accounts_and_delete_action(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertViewIs('admin.users.index')
            ->assertSee($member->name)
            ->assertSee($member->email)
            ->assertSee('action="'.route('admin.users.destroy', $member).'"', false)
            ->assertSee("return confirm('Delete this account? This action cannot be undone.')", false);
    }

    public function test_admin_user_list_hides_anonymized_accounts_not_real_users_named_deleted_user(): void
    {
        $admin = User::factory()->admin()->create();
        $realUser = User::factory()->member()->create([
            'name' => User::DELETED_NAME,
            'email' => 'real-deleted-name@example.com',
        ]);
        $anonymizedUser = User::factory()->member()->create();
        $anonymizedUser->anonymize();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($realUser->email)
            ->assertDontSee($anonymizedUser->email);
    }

    public function test_navbar_link_is_only_shown_to_admins(): void
    {
        // the whole attribute, so other /admin/... URLs don't match
        $link = 'href="'.route('admin.index').'"';

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('home'))
            ->assertSee($link, false);

        // AuthenticateSession would log out a second user on the same session
        $this->flushSession();

        $member = User::factory()->member()->create();
        $this->actingAs($member)
            ->get(route('home'))
            ->assertSee('href="'.route('users.show', $member).'"', false)   // really signed in as the member
            ->assertDontSee($link, false);
    }
}
