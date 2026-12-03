<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CreateAuctionTest extends TestCase
{
    // Rollback after each test so the created auctions don't leak into HomeTest.
    use DatabaseTransactions;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Vintage camera',
            'description' => 'A 1970s film camera.',
            'end_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'start_price' => '10.00',
            'min_increment' => '1.00',
            'item_name' => 'Camera',
            'item_description' => 'Works fine.',
            'condition' => 'used',
            'id_category' => 1,
        ], $overrides);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('auctions.create'))->assertRedirect(route('login'));
        $this->post(route('auctions.store'), $this->validData())->assertRedirect(route('login'));
    }

    public function test_user_sees_form_with_categories(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->get(route('auctions.create'))
            ->assertOk()
            ->assertSee('name="id_category"', false)
            ->assertSee('placeholder="e.g. Vintage camera"', false)
            ->assertSee('placeholder="Describe the auction and its terms"', false)
            ->assertSee('id="end_date-hint"', false)
            ->assertSee('id="start_price-hint"', false)
            ->assertSee('id="min_increment-hint"', false)
            ->assertSee('id="reserve_price-hint"', false)
            ->assertSee('id="buy_now_price-hint"', false)
            ->assertSee('placeholder="e.g. Seiko wristwatch"', false)
            ->assertSee('placeholder="Describe item condition and features"', false)
            ->assertSee('Choose…');
    }

    public function test_user_creates_auction_and_item(): void
    {
        $user = User::findOrFail(3);

        $response = $this->actingAs($user)->post(route('auctions.store'), $this->validData());

        $this->assertDatabaseHas('auction', [
            'title' => 'Vintage camera',
            'id_owner' => $user->id,
            'status' => 'active',
            'reserve_price' => null,
        ]);
        $this->assertDatabaseHas('item', ['name' => 'Camera', 'condition' => 'used', 'id_category' => 1]);
        $response->assertRedirect()->assertSessionHas('success');
    }

    public function test_invalid_data_creates_nothing(): void
    {
        $before = \DB::table('auction')->count();

        $this->actingAs(User::findOrFail(3))
            ->from(route('auctions.create'))
            ->post(route('auctions.store'), $this->validData([
                'start_price' => '0',
                'buy_now_price' => '5',      // not above start price
                'condition' => 'broken',
                'id_category' => 999999,
                'end_date' => now()->subDay()->format('Y-m-d\TH:i'),
            ]))
            ->assertRedirect(route('auctions.create'))
            ->assertSessionHasErrors(['start_price', 'condition', 'id_category', 'end_date']);

        $this->assertSame($before, \DB::table('auction')->count());
    }

    public function test_admin_cannot_create_auction(): void
    {
        $before = \DB::table('auction')->count();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)->get(route('auctions.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('auctions.store'), $this->validData())->assertForbidden();

        $this->assertSame($before, \DB::table('auction')->count());
    }

    public function test_price_out_of_range_or_precision_is_rejected(): void
    {
        $before = \DB::table('auction')->count();

        $this->actingAs(User::findOrFail(3))
            ->from(route('auctions.create'))
            ->post(route('auctions.store'), $this->validData([
                'start_price' => '10000000000',  // above NUMERIC(12,2)
                'min_increment' => '1.005',      // more than 2 decimals
            ]))
            ->assertRedirect(route('auctions.create'))
            ->assertSessionHasErrors(['start_price', 'min_increment']);

        $this->assertSame($before, \DB::table('auction')->count());
    }

    public function test_end_date_needs_one_minute_margin(): void
    {
        Carbon::setTestNow('2026-11-23 15:26:30');

        try {
            $before = \DB::table('auction')->count();

            $this->actingAs(User::findOrFail(3))
                ->from(route('auctions.create'))
                ->post(route('auctions.store'), $this->validData(['end_date' => '2026-11-23T15:27']))
                ->assertRedirect(route('auctions.create'))
                ->assertSessionHasErrors('end_date');

            $this->assertSame($before, \DB::table('auction')->count());
        } finally {
            Carbon::setTestNow();
        }
    }
}
