<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuctionSearchTest extends TestCase
{
    // Auctions inserted by a test are rolled back afterwards, so the seeded data stays intact.
    use DatabaseTransactions;

    public function test_guest_can_access_home_and_search_without_redirect(): void
    {
        $this->assertGuest();

        $this->get(route('home'))->assertOk()->assertViewIs('pages.home');

        $this->get(route('home', ['q' => 'Seiko']))
            ->assertOk()
            ->assertViewIs('pages.home')
            ->assertSee('Seiko Presage Automatic');
    }

    public function test_authenticated_user_can_search(): void
    {
        $this->actingAs(User::query()->firstOrFail())
            ->get(route('home', ['q' => 'Seiko']))
            ->assertOk()
            ->assertSee('Seiko Presage Automatic')
            ->assertDontSee('Custom Gaming PC RTX 3070');
    }

    public function test_search_matches_title_weight_a(): void
    {
        $this->get(route('home', ['q' => 'Seiko']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [1])
            ->assertSee('Seiko Presage Automatic')
            ->assertDontSee('Custom Gaming PC RTX 3070')
            ->assertDontSee('Fender Stratocaster Mexico');
    }

    public function test_search_matches_description_weight_b(): void
    {
        // "sapphire" only appears in the description of auction 1
        $this->get(route('home', ['q' => 'sapphire']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [1])
            ->assertSee('Seiko Presage Automatic')
            ->assertDontSee('Custom Gaming PC RTX 3070');
    }

    public function test_search_matches_item_name_weight_c(): void
    {
        $this->get(route('home', ['q' => 'Stratocaster']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [5])
            ->assertSee('Fender Stratocaster Mexico')
            ->assertDontSee('Seiko Presage Automatic');

        // "Allez" only exists in the item name of auction 4 ("Specialized Allez"), never in its title or description.
        $this->get(route('home', ['q' => 'Allez']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [4])
            ->assertSee('Specialized Road Bike')
            ->assertDontSee('Fender Stratocaster Mexico');
    }

    public function test_search_supports_websearch_syntax(): void
    {
        $this->get(route('home', ['q' => 'Seiko or Stratocaster']))
            ->assertOk()
            ->assertSee('Seiko Presage Automatic')
            ->assertSee('Fender Stratocaster Mexico')
            ->assertDontSee('Custom Gaming PC RTX 3070');
    }

    // A = Title / B = Description / C = item (priority by order)
    public function test_title_match_is_ranked_above_description_match(): void
    {
        // "Stratocaster" only in the description (B) of a new auction; auction 5 has it in title (A) and item (C).
        $this->insertActiveAuction('Leather Watch Strap', 'Padded strap that fits any Stratocaster.');

        $this->get(route('home', ['q' => 'Stratocaster']))
            ->assertOk()
            ->assertSeeInOrder(['Fender Stratocaster Mexico', 'Leather Watch Strap']);

        // Reverse case: "watch" is in the title of the new auction and only in the description of auction 1.
        $this->get(route('home', ['q' => 'watch']))
            ->assertOk()
            ->assertSeeInOrder(['Leather Watch Strap', 'Seiko Presage Automatic']);
    }

    // Empty and invalid input
    public function test_search_without_matches_shows_empty_state(): void
    {
        $this->get(route('home', ['q' => 'submarine']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty())
            ->assertSee('No auctions found for “submarine”.');
    }

    public function test_blank_search_keeps_normal_listing(): void
    {
        $this->get(route('home', ['q' => '   ']))
            ->assertOk()
            ->assertViewHas('q', null)
            ->assertViewHas('auctions', fn ($auctions) => $auctions->count() === 7)
            ->assertDontSee('No auctions found')
            ->assertDontSee('Clear search');
    }

    public function test_search_term_is_trimmed_and_kept_in_the_form(): void
    {
        $this->get(route('home', ['q' => '  Seiko  ']))
            ->assertOk()
            ->assertViewHas('q', 'Seiko')
            ->assertSee('value="Seiko"', false)
            ->assertSee('Clear search')
            ->assertSee('Seiko Presage Automatic');
    }

    public function test_special_characters_do_not_cause_errors(): void
    {
        $this->get(route('home', ['q' => "watch' & | ! ()"]))
            ->assertOk()
            ->assertSee('Seiko Presage Automatic');

        foreach (['!!!', '& | ! ()', '"', ':*', '\\', '-', 'the', "'; DROP TABLE auction;--"] as $query) {
            $this->get(route('home', ['q' => $query]))
                ->assertOk()
                ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty());
        }

        $this->assertSame(12, DB::selectOne('SELECT count(*) AS count FROM lbaw26162.auction')->count);
    }

    public function test_non_string_search_input_does_not_redirect(): void
    {
        $this->get('/?q[]=Seiko')
            ->assertOk()
            ->assertViewHas('q', null);
    }

    // Visiblty (same rule as the public home page)
    public function test_draft_and_stopped_auctions_are_hidden_from_guests(): void
    {
        foreach (['jazz', 'vinyl'] as $query) {
            $this->get(route('home', ['q' => $query]))
                ->assertOk()
                ->assertDontSee('Box of Jazz Vinyl LPs')
                ->assertSee("No auctions found for “{$query}”.");
        }

        $this->get(route('home', ['q' => 'teak']))
            ->assertOk()
            ->assertDontSee('Teak Coffee Table')
            ->assertSee('No auctions found for “teak”.');
    }

    private function insertActiveAuction(string $title, string $description): void
    {
        DB::table('auction')->insert([
            'title' => $title,
            'description' => $description,
            'start_date' => now(),
            'end_date' => now()->addDays(3),
            'start_price' => 15,
            'min_increment' => 1,
            'status' => 'active',
            'id_owner' => 3,
        ]);
    }
}
