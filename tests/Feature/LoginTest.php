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
}
