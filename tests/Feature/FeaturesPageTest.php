<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class FeaturesPageTest extends TestCase
{
    public function test_guest_can_view_main_features(): void
    {
        $this->assertGuest();

        $this->get(route('features'))
            ->assertOk()
            ->assertViewIs('pages.features')
            ->assertSee('Browse and search auctions')
            ->assertSee('Follow bidding transparently')
            ->assertSee('Create and manage listings')
            ->assertSee('Build your seller profile')
            ->assertSee('href="'.route('features').'"', false);
    }

    public function test_authenticated_user_can_view_main_features(): void
    {
        $this->actingAs(User::query()->firstOrFail())
            ->get(route('features'))
            ->assertOk()
            ->assertViewIs('pages.features');
    }
}
