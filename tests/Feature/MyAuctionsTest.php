<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class MyAuctionsTest extends TestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('auctions.myAuctions'))
            ->assertRedirect(route('login'));
    }

    public function test_owner_sees_only_their_own_auctions(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->get(route('auctions.myAuctions'))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->count() === 2)
            ->assertSee('Seiko Presage Automatic')
            ->assertSee('Custom Gaming PC RTX 3070')
            ->assertDontSee('Victorian Mantel Clock');
    }

    public function test_owner_sees_draft_and_stopped_auctions(): void
    {
        $this->actingAs(User::findOrFail(7))
            ->get(route('auctions.myAuctions'))
            ->assertOk()
            ->assertSee('Box of Jazz Vinyl LPs')
            ->assertSee('Teak Coffee Table')
            ->assertSee('draft')
            ->assertSee('stopped');
    }

    public function test_user_without_auctions_sees_empty_message(): void
    {
        $this->actingAs(User::findOrFail(9))
            ->get(route('auctions.myAuctions'))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty())
            ->assertSee('You have not created any auctions yet.');
    }
}