<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// US25 / FR.041: GET /admin/admins/{id}/permissions (R510) and PUT (R511), admins only
class AdminPermissionsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $target = User::factory()->admin()->create();

        $this->get(route('admin.admins.show', $target))->assertRedirect(route('login'));
        $this->put(route('admin.admins.update', $target), ['permissions' => ['manageUsers']])
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_user_is_forbidden(): void
    {
        $member = User::factory()->member()->create();
        $target = User::factory()->admin([])->create();

        $this->actingAs($member)
            ->get(route('admin.admins.show', $target))
            ->assertForbidden();

        $this->actingAs($member)
            ->put(route('admin.admins.update', $target), ['permissions' => ['manageUsers']])
            ->assertForbidden();

        $this->assertDatabaseMissing('admin_permission', ['id_admin' => $target->id]);
    }

    public function test_guest_and_member_cannot_reach_the_admins_list(): void
    {
        $this->get(route('admin.admins.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->member()->create())
            ->get(route('admin.admins.index'))
            ->assertForbidden();
    }

    public function test_admins_list_only_shows_administrators(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Zqx Listed Admin',
            'email' => 'zqx.listed.admin@example.com',
        ]);
        $member = User::factory()->member()->create([
            'name' => 'Zqx Hidden Member',
            'email' => 'zqx.hidden.member@example.com',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.admins.index'))
            ->assertOk()
            ->assertViewIs('admin.admins.admins')
            ->assertSee('Zqx Listed Admin')
            ->assertSee('zqx.listed.admin@example.com')
            ->assertDontSee('Zqx Hidden Member')
            ->assertDontSee('zqx.hidden.member@example.com')
            ->assertSee('href="'.route('admin.admins.show', $admin).'"', false);
    }

    public function test_permissions_page_shows_the_account_and_current_permissions(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->admin([])->create(['name' => 'Zqx Permissions Target']);
        DB::table('admin_permission')->insert([
            'id_admin' => $target->id,
            'permission' => 'manageUsers',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.admins.show', $target))
            ->assertOk()
            ->assertSee('Zqx Permissions Target')
            ->assertSee('Administrator')
            ->assertViewHas('assigned', fn ($assigned) => $assigned === ['manageUsers']);
    }

    public function test_admin_sees_the_permissions_form(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->admin()->create(['name' => 'Zqx Target Admin']);

        $this->actingAs($admin)
            ->get(route('admin.admins.show', $target))
            ->assertOk()
            ->assertViewIs('admin.admins.permissions')
            ->assertSee('Admin permissions')
            ->assertSee('Zqx Target Admin')
            ->assertSee('action="'.route('admin.admins.update', $target).'"', false)
            ->assertSee('value="manageUsers"', false)
            ->assertSee('value="manageAuctions"', false)
            ->assertSee('Manage users')
            ->assertSee('Manage auctions');
    }

    public function test_member_target_is_not_found(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();

        $this->actingAs($admin)
            ->get(route('admin.admins.show', $member))
            ->assertNotFound();

        $this->actingAs($admin)
            ->put(route('admin.admins.update', $member), ['permissions' => ['manageUsers']])
            ->assertNotFound();

        $this->assertDatabaseMissing('admin_permission', ['id_admin' => $member->id]);
    }

    public function test_admin_cannot_change_their_own_permissions(): void
    {
        $admin = User::factory()->admin(['manageAdmins'])->create();

        $this->actingAs($admin)
            ->get(route('admin.admins.show', $admin))
            ->assertOk()
            ->assertSee('You cannot change your own permissions.')
            ->assertDontSee('Save permissions');

        $this->actingAs($admin)
            ->put(route('admin.admins.update', $admin), ['permissions' => ['manageAuctions']])
            ->assertForbidden();

        $saved = $admin->adminPermissions()->pluck('permission')->all();
        $this->assertSame(['manageAdmins'], $saved);
    }

    public function test_valid_data_saves_permissions_and_replaces_previous_ones(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->admin([])->create();
        DB::table('admin_permission')->insert([
            'id_admin' => $target->id,
            'permission' => 'manageAdmins',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.admins.update', $target), [
                'permissions' => ['manageUsers', 'manageAuctions'],
            ])
            ->assertRedirect(route('admin.admins.show', $target))
            ->assertSessionHas('success');

        $saved = $target->adminPermissions()->pluck('permission')->sort()->values()->all();
        $this->assertSame(['manageAuctions', 'manageUsers'], $saved);
        $this->assertDatabaseMissing('admin_permission', [
            'id_admin' => $target->id,
            'permission' => 'manageAdmins',
        ]);
        $this->assertTrue($target->fresh()->hasAdminPermission('manageUsers'));
        $this->assertFalse($target->fresh()->hasAdminPermission('manageAdmins'));
    }

    public function test_empty_permissions_clears_them(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->admin([])->create();
        DB::table('admin_permission')->insert([
            'id_admin' => $target->id,
            'permission' => 'manageUsers',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.admins.update', $target), [])
            ->assertRedirect(route('admin.admins.show', $target))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('admin_permission', ['id_admin' => $target->id]);
    }

    public function test_invalid_data_returns_validation_errors_and_changes_nothing(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->admin([])->create();
        DB::table('admin_permission')->insert([
            'id_admin' => $target->id,
            'permission' => 'manageAdmins',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.admins.show', $target))
            ->put(route('admin.admins.update', $target), [
                'permissions' => ['manageAdmins', 'notARealPermission'],
            ])
            ->assertRedirect(route('admin.admins.show', $target))
            ->assertSessionHasErrors('permissions.1');

        $saved = $target->adminPermissions()->pluck('permission')->all();
        $this->assertSame(['manageAdmins'], $saved);
    }

    public function test_database_rejects_unknown_permission_values(): void
    {
        $target = User::factory()->admin([])->create();

        $this->expectException(QueryException::class);

        DB::table('admin_permission')->insert([
            'id_admin' => $target->id,
            'permission' => 'notARealPermission',
        ]);
    }

    public function test_seeded_admins_have_all_permissions_and_can_open_admin_areas(): void
    {
        foreach ([1, 2] as $id) {
            $seedAdmin = User::findOrFail($id);
            $this->assertTrue($seedAdmin->isAdmin());
            foreach (['manageUsers', 'manageAuctions', 'manageAdmins'] as $permission) {
                $this->assertTrue($seedAdmin->hasAdminPermission($permission));
            }
        }

        $seedAdmin = User::findOrFail(1);
        foreach ([
            'admin.users.index',
            'admin.auctions.index',
            'admin.reports.index',
            'admin.admins.index',
        ] as $route) {
            $this->actingAs($seedAdmin)->get(route($route))->assertOk();
        }
    }
}
