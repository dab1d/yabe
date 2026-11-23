<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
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
            ->assertSee('name="id_category"', false);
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
}
