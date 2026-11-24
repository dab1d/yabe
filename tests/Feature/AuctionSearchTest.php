<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Auctions use made-up words ("Zorblax", "Quixelmop") so seeded data never matches.
class AuctionSearchTest extends TestCase
{
    use DatabaseTransactions;

    // Guests and logged-in users can open the home page and search
    public function test_guest_and_user_can_search(): void
    {
        Auction::factory()->create(['title' => 'Zorblax lamp']);

        $this->get(route('home'))->assertOk()->assertViewIs('pages.home');

        $this->get(route('home', ['q' => 'zorblax']))
            ->assertOk()
            ->assertSee('Zorblax lamp');

        $this->actingAs(User::query()->firstOrFail())
            ->get(route('home', ['q' => 'zorblax']))
            ->assertOk()
            ->assertSee('Zorblax lamp');
    }

    // A word in the title (A), description (B) or item name (C) finds the auction
    #[DataProvider('searchFields')]
    public function test_search_matches_each_field(array $attributes, ?string $itemName): void
    {
        $factory = Auction::factory();
        if ($itemName !== null) {
            $factory = $factory->withItem($itemName);
        }
        $auction = $factory->create($attributes);

        $this->get(route('home', ['q' => 'zorblax']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [$auction->id]);
    }

    public static function searchFields(): array
    {
        return [
            'title' => [['title' => 'Zorblax lamp'], null],
            'description' => [['description' => 'Comes with a zorblax.'], null],
            'item name' => [[], 'Zorblax'],
        ];
    }

    // "or" from websearch syntax returns auctions with either word
    public function test_search_supports_websearch_syntax(): void
    {
        Auction::factory()->create(['title' => 'Zorblax lamp']);
        Auction::factory()->create(['title' => 'Quixelmop chair']);

        $this->get(route('home', ['q' => 'zorblax or quixelmop']))
            ->assertOk()
            ->assertSee('Zorblax lamp')
            ->assertSee('Quixelmop chair')
            ->assertDontSee('Factory auction');
    }

    // A title match (A) is ranked above a description match (B), even when created later
    public function test_title_match_is_ranked_above_description_match(): void
    {
        Auction::factory()->create(['title' => 'Leather strap', 'description' => 'Fits any zorblax.']);
        Auction::factory()->create(['title' => 'Zorblax lamp']);

        $this->get(route('home', ['q' => 'zorblax']))
            ->assertOk()
            ->assertSeeInOrder(['Zorblax lamp', 'Leather strap']);
    }

    // A search without results shows the empty message
    public function test_search_without_matches_shows_empty_state(): void
    {
        $this->get(route('home', ['q' => 'zorblax']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty())
            ->assertSee('No auctions found for “zorblax”.');
    }

    // A blank search shows the normal listing of every active auction
    public function test_blank_search_keeps_normal_listing(): void
    {
        $this->get(route('home', ['q' => '   ']))
            ->assertOk()
            ->assertViewHas('q', null)
            ->assertViewHas('auctions', fn ($auctions) => $auctions->count() === DB::table('auction')->where('status', 'active')->count())
            ->assertDontSee('No auctions found')
            ->assertDontSee('Clear search');
    }

    // The search term is trimmed and stays in the search field
    public function test_search_term_is_trimmed_and_kept_in_the_form(): void
    {
        Auction::factory()->create(['title' => 'Zorblax lamp']);

        $this->get(route('home', ['q' => '  Zorblax  ']))
            ->assertOk()
            ->assertViewHas('q', 'Zorblax')
            ->assertSee('value="Zorblax"', false)
            ->assertSee('Clear search')
            ->assertSee('Zorblax lamp');
    }

    // Operators and quotes around a real word are ignored and still find it
    public function test_special_characters_around_a_word_still_match(): void
    {
        Auction::factory()->create(['title' => 'Zorblax lamp']);

        $this->get(route('home', ['q' => "zorblax' & | ! ()"]))
            ->assertOk()
            ->assertSee('Zorblax lamp');
    }

    // Special characters alone give an empty result, never an error or a changed database
    #[DataProvider('specialCharacters')]
    public function test_special_characters_do_not_cause_errors(string $query): void
    {
        $count = DB::table('auction')->count();

        $this->get(route('home', ['q' => $query]))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty());

        $this->assertSame($count, DB::table('auction')->count());
    }

    public static function specialCharacters(): array
    {
        return array_map(fn ($q) => [$q], ['!!!', '& | ! ()', '"', ':*', '\\', '-', 'the', "'; DROP TABLE auction;--"]);
    }

    // An array instead of text (?q[]=x) is ignored instead of redirecting
    public function test_non_string_search_input_does_not_redirect(): void
    {
        $this->get('/?q[]=Zorblax')
            ->assertOk()
            ->assertViewHas('q', null);
    }

    // Draft, stopped and ended auctions never show up in a search
    #[DataProvider('hiddenStatuses')]
    public function test_hidden_auctions_are_not_searchable(string $status): void
    {
        Auction::factory()->create(['title' => 'Zorblax lamp', 'status' => $status]);

        $this->get(route('home', ['q' => 'zorblax']))
            ->assertOk()
            ->assertDontSee('Zorblax lamp')
            ->assertSee('No auctions found for “zorblax”.');
    }

    public static function hiddenStatuses(): array
    {
        return ['draft' => ['draft'], 'stopped' => ['stopped'], 'ended' => ['ended']];
    }
}
