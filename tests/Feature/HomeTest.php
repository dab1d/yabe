<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_guest_homepage_lists_only_active_auctions(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('placeholder="Search by keywords, exact title, or #ID…"', false)
            ->assertViewHas('auctions', fn ($auctions) => $auctions->count() === 7)
            ->assertSee('Seiko Presage Automatic')
            ->assertDontSee('Box of Jazz Vinyl LPs');
    }

    public function test_search_uses_english_stemming_for_active_auctions(): void
    {
        foreach (['watch', 'watches'] as $query) {
            $this->get(route('home', ['q' => $query]))
                ->assertOk()
                ->assertSee('Seiko Presage Automatic');
        }

        $this->get(route('home', ['q' => 'jazz']))
            ->assertOk()
            ->assertSee('No auctions found for “jazz”.')
            ->assertDontSee('Box of Jazz Vinyl LPs');
    }

    public function test_search_shows_empty_message_and_treats_query_as_data(): void
    {
        $this->get(route('home', ['q' => 'asdfgh']))
            ->assertOk()
            ->assertSee('No auctions found for “asdfgh”.');

        $query = "'; DROP TABLE auction;--";

        $this->get(route('home', ['q' => $query]))
            ->assertOk()
            ->assertSee("No auctions found for “{$query}”.");

        $this->assertSame(12, DB::selectOne('SELECT count(*) AS count FROM lbaw26162.auction')->count);
    }

    public function test_home_auctions_carry_their_first_image_path(): void
    {
        // populate.sql: auction 1 (Seiko) has item 1 with 'uploads/items/seiko_1.jpg'
        $check = fn ($auctions) => $auctions->firstWhere('id', 1)?->item->images->first()?->path === 'uploads/items/seiko_1.jpg';

        $this->get(route('home'))->assertOk()->assertViewHas('auctions', $check);
        $this->get(route('home', ['q' => 'watch']))->assertOk()->assertViewHas('auctions', $check);
        $this->get(route('home', ['q' => '#1']))->assertOk()->assertViewHas('auctions', $check);
    }

    public function test_authenticated_user_can_view_homepage(): void
    {
        $this->actingAs(User::query()->firstOrFail())
            ->get(route('home'))
            ->assertOk();
    }
}
