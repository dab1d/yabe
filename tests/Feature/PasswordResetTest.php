<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_forgot_password_page_is_for_guests_only(): void
    {
        $this->get(route('forgot-password'))->assertOk()->assertViewIs('auth.forgot-password');
        $this->get(route('login'))->assertSee(route('forgot-password'));

        $this->actingAs(User::factory()->create())->get(route('forgot-password'))->assertRedirect();
    }
}
