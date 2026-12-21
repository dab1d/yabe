<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminManageUserTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(?array $permissions = null): User
    {
        return $permissions === null
            ? User::factory()->admin()->create()
            : User::factory()->admin($permissions)->create();
    }

    public function test_list_shows_manage_action_for_members(): void
    {
        $member = User::factory()->member()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('class="btn-secondary" href="'.route('admin.users.show', $member).'"', false)
            ->assertSee('Manage');
    }

    public function test_list_keeps_manage_action_for_admins_only_on_admin_management(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('class="btn-secondary" href="'.route('admin.admins.show', $admin).'"', false);
    }

    public function test_list_does_not_show_manage_action_for_deleted_accounts(): void
    {
        $deleted = User::factory()->member()->create();
        $this->assertTrue($deleted->anonymize());

        $this->actingAs($this->admin())
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee($deleted->email)
            ->assertDontSee('href="'.route('admin.users.show', $deleted).'"', false);
    }

    public function test_management_flow_from_list_to_edit_updates_the_member(): void
    {
        $admin = $this->admin();
        $member = User::factory()->member()->create(['name' => 'Before Name', 'email' => 'before@example.com']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('class="btn-secondary" href="'.route('admin.users.show', $member).'"', false);

        $this->get(route('admin.users.show', $member))
            ->assertOk()
            ->assertSee('href="'.route('admin.users.edit', $member).'"', false)
            ->assertSee('Edit account');

        $this->get(route('admin.users.edit', $member))
            ->assertOk()
            ->assertSee('value="Before Name"', false)
            ->assertSee('value="before@example.com"', false);

        $this->put(route('admin.users.update', $member), [
            'name' => 'After Name',
            'email' => 'after@example.com',
        ])
            ->assertRedirect(route('admin.users.show', $member))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $member->id,
            'name' => 'After Name',
            'email' => 'after@example.com',
        ]);
    }

    public function test_blocked_members_are_not_editable_but_can_be_managed(): void
    {
        $admin = $this->admin();
        $blocked = User::factory()->member()->create(['name' => 'Blocked Name', 'is_blocked' => true]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('class="btn-secondary" href="'.route('admin.users.show', $blocked).'"', false);

        $this->get(route('admin.users.show', $blocked))
            ->assertOk()
            ->assertDontSee(route('admin.users.edit', $blocked))
            ->assertSee('action="'.route('admin.users.unblock', $blocked).'"', false)
            ->assertSee('Unblock account')
            ->assertDontSee('Block account');

        $this->get(route('admin.users.edit', $blocked))->assertForbidden();
        $this->put(route('admin.users.update', $blocked), [
            'name' => 'Changed Name',
            'email' => 'changed@example.com',
        ])->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $blocked->id,
            'name' => 'Blocked Name',
            'is_blocked' => true,
        ]);
    }

    public function test_management_page_exposes_block_and_delete_actions_for_active_members(): void
    {
        $admin = $this->admin();
        $member = User::factory()->member()->create();

        $this->actingAs($admin)
            ->get(route('admin.users.show', $member))
            ->assertOk()
            ->assertSee('action="'.route('admin.users.block', $member).'"', false)
            ->assertSee('Block account')
            ->assertSee('action="'.route('admin.users.destroy', $member).'"', false)
            ->assertSee('Delete account');
    }

    public function test_deleted_account_management_page_has_no_actions(): void
    {
        $admin = $this->admin();
        $deleted = User::factory()->member()->create();
        $this->assertTrue($deleted->anonymize());
        $deleted = $deleted->fresh();

        $this->actingAs($admin)
            ->get(route('admin.users.show', $deleted))
            ->assertOk()
            ->assertDontSee(route('admin.users.edit', $deleted))
            ->assertDontSee(route('admin.users.block', $deleted))
            ->assertDontSee(route('admin.users.unblock', $deleted))
            ->assertDontSee(route('admin.users.destroy', $deleted));
    }

    public function test_admin_without_manage_users_cannot_see_or_use_the_management_action(): void
    {
        $admin = $this->admin(['manageAdmins', 'manageAuctions']);
        $member = User::factory()->member()->create(['name' => 'Protected Name']);

        $this->actingAs($admin)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.show', $member))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.edit', $member))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.users.update', $member), [
            'name' => 'Changed Name',
            'email' => 'changed@example.com',
        ])->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $member->id, 'name' => 'Protected Name']);
    }
}
