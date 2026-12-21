<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    use DatabaseTransactions;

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

    public function test_profile_forms_show_password_placeholders(): void
    {
        $user = User::findOrFail(3);

        $this->actingAs($user)
            ->get(route('users.edit', $user))
            ->assertOk()
            ->assertSee('placeholder="Enter your current password"', false)
            ->assertSee('placeholder="At least 8 characters"', false)
            ->assertSee('placeholder="Enter your new password again"', false);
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

    public function test_guest_is_redirected_from_password_change(): void
    {
        $user = User::findOrFail(3);

        $this->put(route('users.password', $user), [
            'current_password' => '1234',
            'password' => 'x',
            'password_confirmation' => 'different',
        ])->assertRedirect('/login');
    }

    public function test_another_user_cannot_change_the_password(): void
    {
        $owner = User::findOrFail(3);
        $another = User::findOrFail(4);
        $originalHash = $owner->password_hash;

        $this->actingAs($another)
            ->put(route('users.password', $owner), [
                'current_password' => '1234',
                'password' => 'new-pass1!',
                'password_confirmation' => 'new-pass1!',
            ])
            ->assertForbidden();

        $this->assertSame($originalHash, $owner->fresh()->password_hash);
    }

    public function test_owner_can_view_edit_profile_form(): void
    {
        $user = User::findOrFail(3);

        $response = $this->actingAs($user)
            ->get(route('users.edit', $user))
            ->assertOk()
            ->assertViewIs('pages.edit-profile')
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="profile_picture"', false)
            ->assertSee(route('users.password', $user), false)
            ->assertSee('name="current_password"', false)
            ->assertSee('placeholder="Your full name"', false)
            ->assertSee('placeholder="you@example.com"', false)
            ->assertSee('Only needed if you change your e-mail.');

        $profileForm = explode('</form>', $response->getContent(), 2)[0];
        $this->assertStringNotContainsString('name="profile_picture"', $profileForm);
        $this->assertStringNotContainsString('name="password"', $profileForm);
        $this->assertStringNotContainsString('name="password_confirmation"', $profileForm);
    }

    public function test_owner_can_change_password_with_current_password(): void
    {
        $user = User::findOrFail(3);

        $this->actingAs($user)
            ->put(route('users.password', $user), [
                'current_password' => '1234',
                'password' => 'new-pass1!',
                'password_confirmation' => 'new-pass1!',
            ])
            ->assertRedirect(route('users.edit', $user));

        $this->assertTrue(Hash::check('new-pass1!', $user->fresh()->password_hash));
    }

    public function test_google_user_can_change_email_without_a_current_password(): void
    {
        $user = User::factory()->member()->create([
            'google_id' => 'x',
            'password_hash' => null,
        ]);
        $newEmail = Str::uuid().'@example.test';

        $this->actingAs($user)
            ->get(route('users.edit', $user))
            ->assertOk()
            ->assertSee('Set Password')
            ->assertDontSee('name="current_password"', false)
            ->assertDontSee('name="delete_password"', false);

        $this->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $newEmail,
        ])->assertRedirect(route('users.edit', $user));

        $this->assertSame($newEmail, $user->fresh()->email);
    }

    public function test_google_user_can_set_a_password_without_a_current_password(): void
    {
        $user = User::factory()->member()->create([
            'google_id' => 'x',
            'password_hash' => null,
        ]);

        $this->actingAs($user)
            ->put(route('users.password', $user), [
                'password' => 'new-pass1!',
                'password_confirmation' => 'new-pass1!',
            ])
            ->assertRedirect(route('users.edit', $user));

        $this->assertTrue(Hash::check('new-pass1!', $user->fresh()->password_hash));
    }

    public function test_google_user_can_delete_their_account_without_a_current_password(): void
    {
        $user = User::factory()->member()->create([
            'google_id' => 'x',
            'password_hash' => null,
        ]);

        $this->actingAs($user)
            ->delete(route('users.destroy', $user))
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertSame(User::DELETED_NAME, $user->fresh()->name);
        $this->assertTrue($user->fresh()->is_blocked);
    }

    // AuthenticateSession (US04) logs out sessions whose stored hash is stale: the one that changed it must survive
    public function test_changing_the_password_keeps_the_current_session(): void
    {
        $user = User::findOrFail(3);

        $this->post(route('login'), ['email' => $user->email, 'password' => '1234']);
        $this->put(route('users.password', $user), [
            'current_password' => '1234',
            'password' => 'new-pass1!',
            'password_confirmation' => 'new-pass1!',
        ]);
        $this->app['auth']->forgetGuards(); // the next request reloads the user, like a new HTTP request

        $this->get(route('users.edit', $user))->assertOk();
    }

    public function test_invalid_password_change_returns_errors_without_changing_password(): void
    {
        $user = User::findOrFail(3);
        $originalHash = $user->password_hash;

        $this->actingAs($user)
            ->from(route('users.edit', $user))
            ->put(route('users.password', $user), [
                'current_password' => 'incorrect',
                'password' => 'abc',
                'password_confirmation' => 'different',
            ])
            ->assertRedirect(route('users.edit', $user))
            ->assertSessionHasErrors(['current_password', 'password']);

        $this->assertSame($originalHash, $user->fresh()->password_hash);
    }

    public function test_profile_update_ignores_password_and_avatar_fields(): void
    {
        $user = User::findOrFail(3);
        $newEmail = Str::uuid().'@example.test';

        $this->actingAs($user)
            ->put(route('users.update', $user), [
                'name' => 'Updated User',
                'email' => strtoupper($newEmail),
                'profile_picture' => '/images/avatar.png',
                'password' => 'x',
                'password_confirmation' => 'different',
                'current_password' => '1234',
            ])
            ->assertRedirect(route('users.edit', $user));

        $user->refresh();
        $this->assertSame('Updated User', $user->name);
        $this->assertSame($newEmail, $user->email);
        $this->assertNull($user->profile_picture);
        $this->assertTrue(Hash::check('1234', $user->password_hash));
    }

    public function test_changing_email_requires_the_current_password(): void
    {
        $user = User::findOrFail(3);
        $originalEmail = $user->email;

        $this->actingAs($user)
            ->from(route('users.edit', $user))
            ->put(route('users.update', $user), [
                'name' => $user->name,
                'email' => 'changed@example.test',
            ])
            ->assertRedirect(route('users.edit', $user))
            ->assertSessionHasErrors('current_password');

        $this->assertSame($originalEmail, $user->fresh()->email);
    }

    public function test_changing_email_rejects_an_incorrect_current_password(): void
    {
        $user = User::findOrFail(3);
        $originalEmail = $user->email;

        $this->actingAs($user)
            ->from(route('users.edit', $user))
            ->put(route('users.update', $user), [
                'name' => $user->name,
                'email' => 'changed@example.test',
                'current_password' => 'incorrect',
            ])
            ->assertRedirect(route('users.edit', $user))
            ->assertSessionHasErrors('current_password');

        $this->assertSame($originalEmail, $user->fresh()->email);
    }

    public function test_profile_rejects_an_array_email_without_changes(): void
    {
        $user = User::findOrFail(3);
        $originalEmail = $user->email;

        $this->actingAs($user)
            ->from(route('users.edit', $user))
            ->put(route('users.update', $user), [
                'name' => $user->name,
                'email' => ['x'],
                'current_password' => '1234',
            ])
            ->assertRedirect(route('users.edit', $user))
            ->assertSessionHasErrors('email');

        $this->assertSame($originalEmail, $user->fresh()->email);
    }

    public function test_profile_can_be_updated_without_changing_email_or_password(): void
    {
        $user = User::findOrFail(3);

        $this->actingAs($user)
            ->put(route('users.update', $user), [
                'name' => 'Updated Name',
                'email' => $user->email,
                'current_password' => '',
            ])
            ->assertRedirect(route('users.edit', $user));

        $this->assertSame('Updated Name', $user->fresh()->name);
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
                'current_password' => '1234',
            ])
            ->assertRedirect(route('users.edit', $user))
            ->assertSessionHasErrors(['name', 'email']);

        $user->refresh();
        $this->assertSame($originalName, $user->name);
        $this->assertSame($originalEmail, $user->email);

        $this->get(route('users.edit', $user))
            ->assertOk()
            ->assertSee('name-error');
    }

    public function test_profile_update_ignores_external_profile_picture_urls(): void
    {
        $user = User::findOrFail(3);
        $originalPicture = $user->profile_picture;

        $this->actingAs($user)
            ->from(route('users.edit', $user))
            ->put(route('users.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'profile_picture' => 'https://tracker.example/pixel.png',
            ])
            ->assertRedirect(route('users.edit', $user))
            ->assertSessionHasNoErrors();

        $this->assertSame($originalPicture, $user->fresh()->profile_picture);
    }

    public function test_non_numeric_user_ids_return_not_found(): void
    {
        $this->get('/users/abc/edit')->assertNotFound();
        $this->put('/users/abc', [])->assertNotFound();
    }
}
