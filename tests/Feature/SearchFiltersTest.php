<?php

namespace Tests\Feature;

use Tests\TestCase;

// US16 on populate.sql: active 1 Seiko (cat 1, 220€), 2 Gaming PC (cat 2, 600€), 3 Clock (cat 3, 100€),
// 4 Bike (cat 4, 400€), 5 Strat (cat 5, 350€), 6 Jacket (cat 6, 25€), 11 Dumbbells (cat 4, 40€);
// ended 7 Mixer (cat 7, 160€), 8 Steam Deck (cat 2, 290€), 12 Nespresso (cat 7, 30€); 9 draft, 10 stopped.
class SearchFiltersTest extends TestCase
{
    public function test_guest_sees_filter_form_and_auctions(): void
    {
        $this->get(route('advanced-search'))
            ->assertOk()
            ->assertSee('name="category"', false)
            ->assertSee('name="condition"', false)
            ->assertSee('name="min_price"', false)
            ->assertSee('placeholder="e.g. 10.00"', false)
            ->assertSee('name="max_price"', false)
            ->assertSee('placeholder="e.g. 100.00"', false)
            ->assertSee('name="status"', false)
            ->assertSee('Clear filters')
            ->assertSee('Seiko Presage Automatic');
    }

    public function test_category_filter_shows_only_that_category(): void
    {
        $this->get(route('home', ['category' => 4]))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->sort()->values()->all() === [4, 11])
            ->assertSee('Specialized Road Bike')
            ->assertSee('Dumbbell Set 2x20kg')
            ->assertDontSee('Seiko Presage Automatic');
    }

    public function test_price_range_uses_current_price_and_includes_limits(): void
    {
        // Seiko starts at 180 but its highest bid is 220; the clock starts at 90 with a 100 bid
        $this->get(route('home', ['min_price' => 100, 'max_price' => 220]))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->sort()->values()->all() === [1, 3])
            ->assertSee('220.00€')
            ->assertDontSee('Specialized Road Bike')
            ->assertDontSee('Levi');
    }

    public function test_zero_max_price_is_a_filter_not_ignored(): void
    {
        // every auction costs more than 0, so nothing matches
        $this->get(route('home', ['max_price' => 0]))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty());
    }

    public function test_status_filter_shows_only_that_status(): void
    {
        $this->get(route('home', ['status' => 'ended']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->sort()->values()->all() === [7, 8, 12])
            ->assertSee('Steam Deck 512GB')
            ->assertDontSee('Seiko Presage Automatic');
    }

    public function test_condition_filter_shows_only_that_condition(): void
    {
        // only the Dumbbells are new among the active auctions
        $this->get(route('home', ['condition' => 'new']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [11])
            ->assertSee('Dumbbell Set 2x20kg')
            ->assertDontSee('Seiko Presage Automatic');

        // every active auction is used
        $this->get(route('home', ['condition' => 'used']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->sort()->values()->all() === [1, 2, 3, 4, 5, 6]);

        // the only refurbished item is the ended mixer, hidden by the default active status
        $this->get(route('home', ['condition' => 'refurbished']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty());

        $this->get(route('home', ['condition' => 'refurbished', 'status' => 'ended']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [7])
            ->assertSee('KitchenAid Stand Mixer');
    }

    public function test_filters_combine_with_each_other_and_with_search(): void
    {
        $this->get(route('home', ['status' => 'ended', 'category' => 7, 'max_price' => 100]))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [12]);

        $this->get(route('home', ['q' => 'machine', 'status' => 'ended', 'category' => 7]))
            ->assertOk()
            ->assertSee('Nespresso Vertuo Machine')
            ->assertDontSee('KitchenAid Stand Mixer');

        // search by code also respects the filters: #1 is in category 1, not 2
        $this->get(route('home', ['q' => '#1', 'category' => 2]))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->isEmpty());

        $this->get(route('home', ['category' => 6, 'min_price' => 1000]))
            ->assertOk()
            ->assertSee('No auctions match the selected filters.');

        // condition combines with the other filters too: the mixer is the only refurbished item
        $this->get(route('home', ['status' => 'ended', 'condition' => 'refurbished']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [7]);

        $this->get(route('home', ['status' => 'ended', 'category' => 7, 'condition' => 'used']))
            ->assertOk()
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->all() === [12]);
    }

    public function test_invalid_filters_are_ignored_without_errors(): void
    {
        $invalid = [
            ['min_price' => -5],
            ['min_price' => 'abc'],
            ['status' => 'draft'],
            ['status' => 'stopped'],
            ['category' => 999],
            ['category' => 'abc'],
            ['category' => '99999999999'],
            ['category' => ['1']],
            ['condition' => 'broken'],
            ['condition' => ['new']],
        ];

        foreach ($invalid as $query) {
            $this->get(route('advanced-search', $query))
                ->assertOk()
                ->assertSee('role="alert"', false)
                ->assertViewHas('auctions', fn ($auctions) => $auctions->count() === 7)
                ->assertDontSee('Box of Jazz Vinyl LPs')
                ->assertDontSee('Teak Coffee Table');
        }

        // max < min: max is dropped, min still applies
        $this->get(route('advanced-search', ['min_price' => 300, 'max_price' => 100]))
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertViewHas('auctions', fn ($auctions) => $auctions->pluck('id')->sort()->values()->all() === [2, 4, 5]);
    }

    public function test_empty_filter_fields_are_not_errors(): void
    {
        $this->get('/?q=&category=&condition=&min_price=&max_price=&status=active')
            ->assertOk()
            ->assertDontSee('role="alert"', false)
            ->assertViewHas('auctions', fn ($auctions) => $auctions->count() === 7);
    }
}
