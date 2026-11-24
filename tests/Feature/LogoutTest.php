<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    public function test_guest_is_redirected_to_login_without_logging_out(): void
    {
        $this->assertGuest();
        
        $response = $this->post(route('logout'));
        $response->assertRedirect(route('login'));
        
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::findOrFail(3);
        $this->actingAs($user);
        $this->assertAuthenticatedAs($user);

        $response = $this->post(route('logout'));
        $response->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => $user->email,
        ]);
    }

    public function test_logout_invalidates_session(): void
    {
        $user = User::findOrFail(3);
        $this->actingAs($user);
        $this->withSession([
            'private_value' => 'secret',
        ]);

        $oldSessionId = session()->getId();
        $response = $this->post(route('logout'));
        $response->assertRedirect(route('login'));
        $response->assertSessionMissing('private_value');

        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertGuest();
        $this->get(route('auctions.create'))->assertRedirect(route('login'));
    }

}
