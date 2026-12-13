<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// US17 / FR.042: GET /admin/users?q= (R501), admins only
class AdminUserSearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->get(route('admin.users.index', ['q' => 'someone']))->assertRedirect(route('login'));
    }

    public function test_member_is_forbidden(): void
    {
        $this->actingAs(User::factory()->member()->create())
            ->get(route('admin.users.index', ['q' => 'someone']))
            ->assertForbidden();
    }

    public function test_admin_lists_accounts_without_a_query(): void
    {
        $user = User::factory()->member()->create(['name' => 'Zqx Listed Account']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertViewIs('admin.users.index')
            ->assertSee('Find users')
            ->assertSee('Zqx Listed Account')
            ->assertSee($user->email);
    }

    public function test_admin_searches_by_name(): void
    {
        $alpha = User::factory()->member()->create(['name' => 'Zqx Alpha Person', 'email' => 'zqx.alpha@example.com']);
        $beta = User::factory()->member()->create(['name' => 'Zqx Beta Person', 'email' => 'zqx.beta@example.com']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.users.index', ['q' => 'Alpha']))
            ->assertOk()
            ->assertSee($alpha->name)
            ->assertSee($alpha->email)
            ->assertDontSee($beta->name)
            ->assertDontSee($beta->email);
    }

    public function test_admin_searches_by_email_case_insensitively(): void
    {
        $target = User::factory()->member()->create(['name' => 'Zqx Email Target', 'email' => 'zqx.email.target@example.com']);
        $other = User::factory()->member()->create(['name' => 'Zqx Email Other', 'email' => 'zqx.email.other@example.com']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.users.index', ['q' => 'ZQX.EMAIL.TARGET']))
            ->assertOk()
            ->assertSee($target->name)
            ->assertSee($target->email)
            ->assertDontSee($other->name)
            ->assertDontSee($other->email);
    }

    public function test_like_wildcards_are_matched_literally(): void
    {
        $literal = User::factory()->member()->create(['name' => 'Zqx 100% Seller', 'email' => 'zqx.percent@example.com']);
        $other = User::factory()->member()->create(['name' => 'Zqx Other Seller', 'email' => 'zqx.other@example.com']);

        // A stray "%" must not become "every account".
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.users.index', ['q' => '%']))
            ->assertOk()
            ->assertSee($literal->name)
            ->assertDontSee($other->name);
    }

    public function test_unmatched_search_shows_no_accounts(): void
    {
        $existing = User::factory()->member()->create(['name' => 'Zqx Existing Account']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.users.index', ['q' => 'no-such-account-zqx']))
            ->assertOk()
            ->assertSee('No accounts match your search.')
            ->assertDontSee($existing->name);
    }
}
