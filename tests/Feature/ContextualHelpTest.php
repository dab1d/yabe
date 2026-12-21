<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ContextualHelpTest extends TestCase
{
    use DatabaseTransactions;

    public function test_home_search_has_contextual_help(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Help: searching auctions')
            ->assertSee('<code>#</code> followed by an auction ID', false)
            ->assertSee('<details', false)
            ->assertDontSee('<details open', false)
            ->assertSee('aria-label="Help: searching auctions"', false)
            ->assertSee('<summary', false);
    }

    public function test_auction_form_has_help_only_for_advanced_pricing_fields(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->get(route('auctions.create'))
            ->assertOk()
            ->assertSee('Help: Minimum increment (€)')
            ->assertSee('Help: Reserve price (€, optional)')
            ->assertSee('Help: Buy now price (€, optional)')
            ->assertSee('A secret minimum price.')
            ->assertDontSee('Help: Title')
            ->assertDontSee('Help: Category');
    }

    public function test_auction_page_has_help_for_bidding_and_reporting(): void
    {
        $auctionUrl = route('auctions.show', 1);

        $this->actingAs(User::findOrFail(5))
            ->get($auctionUrl)
            ->assertOk()
            ->assertSee('Help: Your bid (€)')
            ->assertSee('You cannot outbid yourself.');

        $this->actingAs(User::findOrFail(4))
            ->get($auctionUrl)
            ->assertOk()
            ->assertSee('Help: Reason for reporting')
            ->assertSee('Reports are reviewed by moderators.');
    }

    public function test_register_form_explains_password_rules(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Help: Password')
            ->assertSee('at least 8 characters, including letters, numbers and symbols');
    }

    public function test_advanced_search_has_contextual_help(): void
    {
        $this->get(route('advanced-search'))
            ->assertOk()
            ->assertSee('Help: advanced search filters')
            ->assertSee('leaving a field empty ignores it');
    }

    public function test_credit_form_has_contextual_help(): void
    {
        $user = User::findOrFail(5);

        $this->actingAs($user)
            ->get(route('users.credit', $user))
            ->assertOk()
            ->assertSee('Help: Amount (€)')
            ->assertSee('the amount is reserved from your balance');
    }

    public function test_auction_page_has_help_for_reviewing_the_seller(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->get(route('auctions.show', 8))
            ->assertOk()
            ->assertSee('Help: Rating (1-5)')
            ->assertSee('Help: Comment (optional)');
    }
}
