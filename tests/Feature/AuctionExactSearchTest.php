<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuctionExactSearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_can_search_by_reference_code(): void
    {
        $this->assertGuest();

        foreach (['#1', '1', 'AUC-1', 'auc-1', ' #1 '] as $query) {
            $this->get(route('home', ['q' => $query]))
                ->assertOk()
                ->assertViewIs('pages.home')
                ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [1])
                ->assertViewHas('exactMatch', fn ($auction) => $auction?->id === 1)
                ->assertSee('Seiko Presage Automatic')
                ->assertSee('Exact match')
                ->assertSee(route('auctions.show', 1))
                ->assertDontSee('Custom Gaming PC RTX 3070')
                ->assertDontSee('Fender Stratocaster Mexico');
        }
    }

    public function test_unknown_reference_code_shows_empty_state(): void
    {
        foreach (['#99999', 'AUC-99999', '#99999999999999999999'] as $query) {
            $this->get(route('home', ['q' => $query]))
                ->assertOk()
                ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty())
                ->assertViewHas('exactMatch', null)
                ->assertSee("No auctions found for “{$query}”.");
        }
    }

    public function test_number_that_is_not_an_id_falls_back_to_keyword_search(): void
    {
        $this->get(route('home', ['q' => '3070']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [2])
            ->assertViewHas('exactMatch', null)
            ->assertSee('Custom Gaming PC RTX 3070')
            ->assertDontSee('Exact match');

        // Digits beyond the INTEGER range
        $this->get(route('home', ['q' => '99999999999999999999']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty());
    }

    public function test_reference_code_respects_public_visibility(): void
    {
        // 9 = draft, 10 = stopped, 12 = ended (not listed on the home page).
        foreach (['#9', '9', '#10', 'AUC-10', '#12'] as $query) {
            $this->get(route('home', ['q' => $query]))
                ->assertOk()
                ->assertViewHas('exactMatch', null)
                ->assertDontSee('Box of Jazz Vinyl LPs')
                ->assertDontSee('Teak Coffee Table')
                ->assertDontSee('Nespresso Vertuo Machine');
        }
    }

    public function test_listing_shows_reference_codes(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('#5')
            ->assertSee('#11')
            ->assertDontSee('Exact match');
    }

    // Exact title / item name 
    public function test_exact_title_is_case_insensitive_and_shown_as_exact_match(): void
    {
        foreach (['Seiko Presage Automatic', 'seiko presage automatic', '"Seiko Presage Automatic"'] as $query) {
            $this->get(route('home', ['q' => $query]))
                ->assertOk()
                ->assertViewHas('auctions', fn ($auctions) => $auctions->first()->id === 1)
                ->assertViewHas('exactMatch', fn ($auction) => $auction?->id === 1)
                ->assertSee('Exact match')
                ->assertDontSee('Custom Gaming PC RTX 3070');
        }
    }

    public function test_exact_item_name_is_shown_as_exact_match(): void
    {
        $this->get(route('home', ['q' => 'gaming pc']))
            ->assertOk()
            ->assertViewHas('exactMatch', fn ($auction) => $auction?->id === 2)
            ->assertSee('Custom Gaming PC RTX 3070')
            ->assertSee('Exact match');
    }

    public function test_exact_title_is_ranked_above_better_keyword_matches(): void
    {
        // Auction 1 has "Seiko" in the title (A) and item name (C), so it would outrank this one on ts_rank alone.
        $id = DB::table('auction')->insertGetId([
            'title' => 'Seiko',
            'description' => 'Empty watch box.',
            'start_date' => now(),
            'end_date' => now()->addDays(3),
            'start_price' => 15,
            'min_increment' => 1,
            'status' => 'active',
            'id_owner' => 3,
        ]);

        $this->get(route('home', ['q' => 'seiko']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [$id, 1])
            ->assertViewHas('exactMatch', fn ($auction) => $auction?->id === $id);
    }

    public function test_quoted_phrase_uses_full_text_phrase_search(): void
    {
        $this->get(route('home', ['q' => '"Custom Gaming PC"']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [2])
            ->assertSee('Custom Gaming PC RTX 3070')
            ->assertDontSee('Seiko Presage Automatic');

        // Same words in a different order are not the phrase.
        $this->get(route('home', ['q' => '"PC Gaming Custom"']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty());
    }

    public function test_partial_title_is_not_an_exact_match(): void
    {
        $this->get(route('home', ['q' => 'Seiko Presage Automatic Watch']))
            ->assertOk()
            ->assertViewHas('exactMatch', null);
    }
}
