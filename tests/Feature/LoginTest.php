<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginTest extends TestCase
{
    public function test_guest_can_view_login_form_with_input_placeholders(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('placeholder="you@example.com"', false)
            ->assertSee('placeholder="Enter your password"', false);
    }

    public function test_successful_login_shows_a_success_message(): void
    {
        $this->post(route('login'), ['email' => 'd@d.d', 'password' => '1234'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('success', 'You have logged in successfully!');

        $this->get(route('home'))->assertSee('You have logged in successfully!');
    }

    public function test_failed_login_without_referer_redirects_to_login(): void
    {
        $this->post(route('login'), ['email' => 'nobody@example.test', 'password' => 'wrong'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
