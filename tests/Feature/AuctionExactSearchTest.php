<?php

namespace Tests\Feature;

use App\Models\Auction;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Auctions use made-up words ("Zorblax", "Quixelmop") so seeded data never matches.
class AuctionExactSearchTest extends TestCase
{
    use DatabaseTransactions;

    // "#id", "id", "AUC-id" (any case, with spaces) finds only that auction as the exact match
    #[DataProvider('referenceCodes')]
    public function test_guest_can_search_by_reference_code(string $format): void
    {
        $auction = Auction::factory()->create(['title' => 'Zorblax lamp']);

        $this->get(route('home', ['q' => sprintf($format, $auction->id)]))
            ->assertOk()
            ->assertViewIs('pages.home')
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [$auction->id])
            ->assertViewHas('exactMatch', fn ($match) => $match?->id === $auction->id)
            ->assertSee('Zorblax lamp')
            ->assertSee('Exact match')
            ->assertSee(route('auctions.show', $auction->id));
    }

    public static function referenceCodes(): array
    {
        return array_map(fn ($f) => [$f], ['#%d', '%d', 'AUC-%d', 'auc-%d', ' #%d ']);
    }

    // A code that doesn't exist, even beyond the INTEGER range, shows the empty message
    #[DataProvider('unknownCodes')]
    public function test_unknown_reference_code_shows_empty_state(string $query): void
    {
        $this->get(route('home', ['q' => $query]))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty())
            ->assertViewHas('exactMatch', null)
            ->assertSee("No auctions found for “{$query}”.");
    }

    public static function unknownCodes(): array
    {
        return array_map(fn ($q) => [$q], ['#2147483647', 'AUC-2147483647', '#99999999999999999999']);
    }

    // A plain number that is not an auction code is searched as a keyword
    public function test_number_that_is_not_an_id_falls_back_to_keyword_search(): void
    {
        $auction = Auction::factory()->create(['title' => 'Zorblax 2147483646']);

        $this->get(route('home', ['q' => '2147483646']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [$auction->id])
            ->assertViewHas('exactMatch', null)
            ->assertDontSee('Exact match');

        // Digits beyond the INTEGER range
        $this->get(route('home', ['q' => '99999999999999999999']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty());
    }

    // Draft, stopped and ended auctions are not found by their code
    #[DataProvider('hiddenStatuses')]
    public function test_reference_code_respects_public_visibility(string $status): void
    {
        $auction = Auction::factory()->create(['title' => 'Zorblax lamp', 'status' => $status]);

        foreach (['#%d', '%d'] as $format) {
            $this->get(route('home', ['q' => sprintf($format, $auction->id)]))
                ->assertOk()
                ->assertViewHas('exactMatch', null)
                ->assertDontSee('Zorblax lamp');
        }
    }

    public static function hiddenStatuses(): array
    {
        return ['draft' => ['draft'], 'stopped' => ['stopped'], 'ended' => ['ended']];
    }

    // The normal listing shows each auction's code but no exact match
    public function test_listing_shows_reference_codes(): void
    {
        $auction = Auction::factory()->create();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('#' . $auction->id)
            ->assertDontSee('Exact match');
    }

    // The full title, in any case or in quotes, is the exact match and comes first
    #[DataProvider('exactTitles')]
    public function test_exact_title_is_case_insensitive_and_shown_as_exact_match(string $query): void
    {
        Auction::factory()->create(['title' => 'Zorblax lamp shade']);
        $auction = Auction::factory()->create(['title' => 'Zorblax Lamp']);

        $this->get(route('home', ['q' => $query]))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->first()->id === $auction->id)
            ->assertViewHas('exactMatch', fn ($match) => $match?->id === $auction->id)
            ->assertSee('Exact match');
    }

    public static function exactTitles(): array
    {
        return array_map(fn ($q) => [$q], ['Zorblax Lamp', 'zorblax lamp', '"Zorblax Lamp"']);
    }

    // The full item name is also an exact match
    public function test_exact_item_name_is_shown_as_exact_match(): void
    {
        $auction = Auction::factory()->withItem('Zorblax Gadget')->create(['title' => 'Quixelmop bundle']);

        $this->get(route('home', ['q' => 'zorblax gadget']))
            ->assertOk()
            ->assertViewHas('exactMatch', fn ($match) => $match?->id === $auction->id)
            ->assertSee('Quixelmop bundle')
            ->assertSee('Exact match');
    }

    // The exact title beats an auction that would rank higher on keywords alone
    public function test_exact_title_is_ranked_above_better_keyword_matches(): void
    {
        // has "Zorblax" in the title (A) and item name (C), so it wins on ts_rank alone
        $better = Auction::factory()->withItem('Zorblax strap')->create(['title' => 'Zorblax watch']);
        $exact = Auction::factory()->create(['title' => 'Zorblax', 'description' => 'Empty box.']);

        $this->get(route('home', ['q' => 'zorblax']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [$exact->id, $better->id])
            ->assertViewHas('exactMatch', fn ($match) => $match?->id === $exact->id);
    }

    // Quotes search for the words in that exact order
    public function test_quoted_phrase_uses_full_text_phrase_search(): void
    {
        $auction = Auction::factory()->create(['title' => 'Zorblax Quixelmop Lamp']);

        $this->get(route('home', ['q' => '"Zorblax Quixelmop"']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [$auction->id]);

        $this->get(route('home', ['q' => '"Quixelmop Zorblax"']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty());
    }

    // A title with an extra word is not an exact match
    public function test_partial_title_is_not_an_exact_match(): void
    {
        Auction::factory()->create(['title' => 'Zorblax Lamp']);

        $this->get(route('home', ['q' => 'Zorblax Lamp Deluxe']))
            ->assertOk()
            ->assertViewHas('exactMatch', null);
    }
}
