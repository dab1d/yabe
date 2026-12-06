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
            ->assertSeeInOrder(['Find users', 'Create account', 'Manage auctions'])
            // none of the entry routes exists yet, so no card is a link
            ->assertSee('Coming soon')
            ->assertDontSee('href="'.url('/admin/users').'"', false);
    }

    // admins can't bid (BR.101), so the navbar hides "My bids" from them
    public function test_my_bids_link_is_only_shown_to_members(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertDontSee('href="'.route('users.bids', $admin).'"', false);

        // AuthenticateSession would log out a second user on the same session
        $this->flushSession();

        $this->actingAs($member)
            ->get(route('home'))
            ->assertSee('href="'.route('users.bids', $member).'"', false);
    }

    public function test_navbar_link_is_only_shown_to_admins(): void
    {
        // the whole attribute, so other /admin/... URLs don't match
        $link = 'href="'.route('admin.index').'"';

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('home'))
            ->assertSee($link, false);

        $this->actingAs(User::factory()->member()->create())
            ->get(route('home'))
            ->assertDontSee($link, false);
    }
}
