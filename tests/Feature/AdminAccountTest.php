<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// US24: GET /admin/users/create (R503) and POST /admin/users (R504), admins only
class AdminAccountTest extends TestCase
{
    use DatabaseTransactions;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'New Admin',
            'email' => 'new.admin@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ], $overrides);
    }

    public function test_guest_and_member_cannot_reach_the_form_or_create(): void
    {
        $this->get(route('admin.users.create'))->assertRedirect(route('login'));
        $this->post(route('admin.users.store'), $this->payload())->assertRedirect(route('login'));

        $member = User::factory()->member()->create();
        $this->actingAs($member)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($member)->post(route('admin.users.store'), $this->payload())->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'new.admin@example.com']);
    }

    public function test_admin_sees_the_form(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertViewIs('admin.users.create');
    }

    public function test_admin_creates_an_admin_and_stays_logged_in(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->payload(['email' => ' New.Admin@Example.com ']))
            ->assertRedirect(route('admin.index'))
            ->assertSessionHas('success');

        $created = User::where('email', 'new.admin@example.com')->firstOrFail();
        $this->assertTrue($created->isAdmin());
        $this->assertFalse($created->isMember());
        $this->assertAuthenticatedAs($admin);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->member()->create(['email' => 'taken@example.com']);

        $this->actingAs($admin)
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), $this->payload(['email' => 'taken@example.com']))
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors('email');
    }
}
