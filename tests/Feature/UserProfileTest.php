<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    public function test_guest_is_redirected_from_edit_profile(): void
    {
        $user = User::findOrFail(3);

        $this->get(route('users.edit', $user))
            ->assertRedirect('/login');

        $this->put(route('users.update', $user), [
            'name' => 'Changed Name',
            'email' => 'changed@example.test',
        ])->assertRedirect('/login');
    }

    public function test_another_user_cannot_edit_profile(): void
    {
        $owner = User::findOrFail(3);
        $another = User::findOrFail(4);

        $this->actingAs($another);

        $this->get(route('users.edit', $owner))->assertForbidden();
        $this->put(route('users.update', $owner), [
            'name' => 'Changed Name',
            'email' => 'changed@example.test',
        ])->assertForbidden();
    }

    public function test_owner_can_view_edit_profile_form(): void
    {
        $user = User::findOrFail(3);

        $this->actingAs($user)
            ->get(route('users.edit', $user))
            ->assertOk()
            ->assertViewIs('pages.edit-profile')
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="profile_picture"', false);
    }

    public function test_owner_can_update_profile_and_password(): void
    {
        $user = User::findOrFail(3);
        $originalName = $user->name;
        $originalEmail = $user->email;
        $originalPassword = $user->password_hash;
        $newEmail = Str::uuid() . '@example.test';

        $this->actingAs($user)
            ->put(route('users.update', $user), [
                'name' => 'Updated User',
                'email' => strtoupper($newEmail),
                'profile_picture' => '/images/avatar.png',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect(route('users.edit', $user));

        $user->refresh();
        $this->assertSame('Updated User', $user->name);
        $this->assertSame($newEmail, $user->email);
        $this->assertSame('/images/avatar.png', $user->profile_picture);
        $this->assertTrue(Hash::check('new-password', $user->password_hash));

        $user->name = $originalName;
        $user->email = $originalEmail;
        $user->profile_picture = null;
        $user->password_hash = $originalPassword;
        $user->save();
    }

    public function test_invalid_profile_data_returns_errors_and_changes_nothing(): void
    {
        $user = User::findOrFail(3);
        $originalName = $user->name;
        $originalEmail = $user->email;

        $this->actingAs($user)
            ->from(route('users.edit', $user))
            ->put(route('users.update', $user), [
                'name' => '',
                'email' => 'not-an-email',
                'password' => 'abc',
                'password_confirmation' => 'different',
            ])
            ->assertRedirect(route('users.edit', $user))
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $user->refresh();
        $this->assertSame($originalName, $user->name);
        $this->assertSame($originalEmail, $user->email);
    }
}
