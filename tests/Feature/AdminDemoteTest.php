<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminDemoteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $target = User::factory()->admin()->create();

        $this->delete(route('admin.admins.demote', $target))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('admin', ['id_user' => $target->id]);
        $this->assertDatabaseMissing('authenticated_user', ['id_user' => $target->id]);
    }

    public function test_member_is_forbidden(): void
    {
        $member = User::factory()->member()->create();
        $target = User::factory()->admin(['manageUsers'])->create();

        $this->actingAs($member)
            ->delete(route('admin.admins.demote', $target))
            ->assertForbidden();

        $this->assertDatabaseHas('admin', ['id_user' => $target->id]);
        $this->assertDatabaseHas('admin_permission', [
            'id_admin' => $target->id,
            'permission' => 'manageUsers',
        ]);
        $this->assertDatabaseMissing('authenticated_user', ['id_user' => $target->id]);
    }

    public function test_admin_without_manage_admins_is_forbidden(): void
    {
        $admin = User::factory()->admin(['manageUsers', 'manageAuctions'])->create();
        $target = User::factory()->admin(['manageUsers'])->create();

        $this->actingAs($admin)
            ->delete(route('admin.admins.demote', $target))
            ->assertForbidden();

        $this->assertDatabaseHas('admin', ['id_user' => $target->id]);
        $this->assertDatabaseHas('admin_permission', [
            'id_admin' => $target->id,
            'permission' => 'manageUsers',
        ]);
        $this->assertDatabaseMissing('authenticated_user', ['id_user' => $target->id]);
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $admin = User::factory()->admin(['manageAdmins'])->create();

        $this->actingAs($admin)
            ->delete(route('admin.admins.demote', $admin))
            ->assertForbidden();

        $this->assertDatabaseHas('admin', ['id_user' => $admin->id]);
        $this->assertDatabaseHas('admin_permission', [
            'id_admin' => $admin->id,
            'permission' => 'manageAdmins',
        ]);
        $this->assertDatabaseMissing('authenticated_user', ['id_user' => $admin->id]);
    }

    public function test_member_target_is_not_found(): void
    {
        $admin = User::factory()->admin(['manageAdmins'])->create();
        $member = User::factory()->member()->create();

        $this->actingAs($admin)
            ->delete(route('admin.admins.demote', $member))
            ->assertNotFound();

        $this->assertDatabaseMissing('admin', ['id_user' => $member->id]);
        $this->assertDatabaseHas('authenticated_user', ['id_user' => $member->id]);
    }

    public function test_nonexistent_target_is_not_found(): void
    {
        $admin = User::factory()->admin(['manageAdmins'])->create();

        $this->actingAs($admin)
            ->delete(route('admin.admins.demote', 999999))
            ->assertNotFound();
    }

    public function test_manage_admins_admin_demotes_another_admin(): void
    {
        $admin = User::factory()->admin(['manageAdmins'])->create();
        $target = User::factory()->admin(['manageUsers', 'manageAuctions'])->create([
            'name' => 'Demoted Administrator',
            'email' => 'demoted.admin@example.com',
            'google_id' => 'google-demoted-admin',
        ]);
        $before = $target->fresh();

        $report = Report::query()->create([
            'reason' => 'Report reviewed by the target admin.',
            'status' => 'resolved',
            'id_admin' => $target->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.admins.demote', $target))
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('admin', ['id_user' => $target->id]);
        $this->assertDatabaseMissing('admin_permission', ['id_admin' => $target->id]);
        $this->assertDatabaseHas('report', [
            'id' => $report->id,
            'status' => 'resolved',
            'id_admin' => null,
        ]);

        $after = $target->fresh();
        $this->assertNotNull($after);
        $this->assertSame($before->id, $after->id);
        $this->assertSame('Demoted Administrator', $after->name);
        $this->assertSame('demoted.admin@example.com', $after->email);
        $this->assertSame($before->password_hash, $after->password_hash);
        $this->assertSame('google-demoted-admin', $after->google_id);
        $this->assertFalse($after->isAdmin());
        $this->assertTrue($after->isMember());
        $this->assertNotNull($after->authenticatedUser);
        $this->assertSame(0.0, (float) $after->authenticatedUser->credit_balance);
        $this->assertSame(0.0, (float) $after->authenticatedUser->reserved_balance);

        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login'), [
            'email' => 'demoted.admin@example.com',
            'password' => 'password',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($after);

        $this->get(route('admin.index'))->assertForbidden();
    }

    public function test_demoted_admin_appears_as_user_and_can_be_edited(): void
    {
        $admin = User::factory()->admin(['manageAdmins', 'manageUsers'])->create();
        $target = User::factory()->admin(['manageUsers'])->create([
            'name' => 'Former Admin',
            'email' => 'former.admin@example.com',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.admins.demote', $target))
            ->assertRedirect(route('admin.admins.index'));

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSeeInOrder(['former.admin@example.com', 'Role:', 'User']);

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $target))
            ->assertOk();
    }

    public function test_permissions_page_shows_the_demote_button_only_for_another_admin(): void
    {
        $admin = User::factory()->admin(['manageAdmins'])->create();
        $target = User::factory()->admin([])->create();

        $this->actingAs($admin)
            ->get(route('admin.admins.show', $target))
            ->assertOk()
            ->assertSee('Demote to user')
            ->assertSee('action="'.route('admin.admins.demote', $target).'"', false)
            ->assertSee('value="DELETE"', false)
            ->assertSee("confirm('Demote this administrator to a regular user?')", false);

        $this->actingAs($admin)
            ->get(route('admin.admins.show', $admin))
            ->assertOk()
            ->assertDontSee('Demote to user')
            ->assertDontSee('action="'.route('admin.admins.demote', $admin).'"', false);
    }

    public function test_admins_list_shows_the_demote_button_only_for_other_admins(): void
    {
        $admin = User::factory()->admin(['manageAdmins'])->create();
        $target = User::factory()->admin([])->create();

        $this->actingAs($admin)
            ->get(route('admin.admins.index'))
            ->assertOk()
            ->assertSee('action="'.route('admin.admins.demote', $target).'"', false)
            ->assertDontSee('action="'.route('admin.admins.demote', $admin).'"', false);
    }
}
