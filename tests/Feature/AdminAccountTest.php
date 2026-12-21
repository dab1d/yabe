<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// US19 / US24: GET /admin/users/create (R503) and POST /admin/users (R504), admins only
class AdminAccountTest extends TestCase
{
    use DatabaseTransactions;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'account_type' => 'admin',
            'name' => 'New Account',
            'email' => 'new.account@example.com',
            'password' => 'secret123!',
            'password_confirmation' => 'secret123!',
        ], $overrides);
    }

    public function test_guest_and_member_cannot_reach_the_form_or_create(): void
    {
        $this->get(route('admin.users.create'))->assertRedirect(route('login'));
        $this->post(route('admin.users.store'), $this->payload())->assertRedirect(route('login'));

        $member = User::factory()->member()->create();
        $this->actingAs($member)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($member)->post(route('admin.users.store'), $this->payload())->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'new.account@example.com']);
    }

    public function test_admin_sees_the_form(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertViewIs('admin.users.create')
            ->assertSee('Create account')
            ->assertSee('value="member"', false)
            ->assertSee('value="admin"', false)
            ->assertSee('value="manageUsers"', false)
            ->assertSee('value="manageAuctions"', false);
    }

    public function test_admin_creates_an_admin_and_stays_logged_in(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->payload([
                'email' => ' New.Admin@Example.com ',
                'name' => 'New Admin',
            ]))
            ->assertRedirect(route('admin.index'))
            ->assertSessionHas('success');

        $created = User::where('email', 'new.admin@example.com')->firstOrFail();
        $this->assertTrue($created->isAdmin());
        $this->assertFalse($created->isMember());
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_creates_an_admin_with_selected_permissions(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->payload([
                'email' => 'new.admin@example.com',
                'permissions' => ['manageUsers', 'manageAuctions'],
            ]))
            ->assertRedirect(route('admin.index'))
            ->assertSessionHas('success');

        $created = User::where('email', 'new.admin@example.com')->firstOrFail();
        $saved = $created->adminPermissions()->pluck('permission')->sort()->values()->all();
        $this->assertSame(['manageAuctions', 'manageUsers'], $saved);
        $this->assertSame(2, $created->adminPermissions()->count());
    }

    public function test_admin_creation_rejects_unknown_permission_values(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), $this->payload([
                'email' => 'new.admin@example.com',
                'permissions' => ['notARealPermission'],
            ]))
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors('permissions.0');

        $this->assertDatabaseMissing('users', ['email' => 'new.admin@example.com']);
    }

    public function test_member_creation_with_permissions_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), $this->payload([
                'account_type' => 'member',
                'email' => 'new.member@example.com',
                'permissions' => ['manageUsers'],
            ]))
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors(['permissions' => 'Permissions can only be assigned to administrator accounts.']);

        $this->followingRedirects()
            ->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Permissions can only be assigned to administrator accounts.');

        $this->assertDatabaseMissing('users', ['email' => 'new.member@example.com']);
    }

    public function test_admin_creates_a_member(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->payload([
                'account_type' => 'member',
                'email' => 'new.member@example.com',
                'name' => 'New Member',
            ]))
            ->assertRedirect(route('admin.index'))
            ->assertSessionHas('success', 'The user account was created.');

        $created = User::where('email', 'new.member@example.com')->firstOrFail();
        $this->assertTrue($created->isMember());
        $this->assertFalse($created->isAdmin());
        $this->assertDatabaseHas('authenticated_user', ['id_user' => $created->id]);
    }

    public function test_invalid_account_type_does_not_create_an_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), $this->payload([
                'account_type' => 'unsupported',
            ]))
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors('account_type');

        $this->assertDatabaseMissing('users', ['email' => 'new.account@example.com']);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->member()->create(['email' => 'taken@example.com']);

        $this->actingAs($admin)
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), $this->payload([
                'email' => 'taken@example.com',
                'name' => 'Duplicate Account',
            ]))
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors('email');
    }
}
