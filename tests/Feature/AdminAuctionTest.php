<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// US59: GET /admin/auctions (R512), admins only
class AdminAuctionTest extends TestCase
{
    use DatabaseTransactions;

    private function visit(array $query = [])
    {
        return $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.auctions.index', $query));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.auctions.index'))->assertRedirect(route('login'));
    }

    public function test_member_is_forbidden(): void
    {
        $this->actingAs(User::factory()->member()->create())
            ->get(route('admin.auctions.index'))
            ->assertForbidden();
    }

    public function test_admin_area_links_to_the_list(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.index'))
            ->assertSee('href="'.route('admin.auctions.index').'"', false);
    }

    public function test_admin_sees_auctions_in_every_status_newest_first(): void
    {
        $seller = User::factory()->member()->create(['name' => 'Factory Seller']);
        foreach (Auction::STATUSES as $status) {
            Auction::factory()->create([
                'title' => "Factory {$status} auction",
                'status' => $status,
                'id_owner' => $seller->id,
            ]);
        }

        $this->visit()
            ->assertOk()
            ->assertViewIs('admin.auctions.index')
            ->assertSee('Factory Seller')
            ->assertSeeInOrder(['Factory active auction', 'Active'])
            ->assertSeeInOrder(['Factory ended auction', 'Ended'])
            ->assertSeeInOrder(['Factory draft auction', 'Draft'])
            ->assertSeeInOrder(['Factory stopped auction', 'Stopped'])
            ->assertSee('220.00€') // Seiko's highest bid, not its start price
            ->assertViewHas('auctions', function ($auctions) {
                $dates = $auctions->pluck('start_date');

                return $auctions->total() === Auction::count()
                    && $dates->all() === $dates->sortDesc()->values()->all();
            });
    }

    public function test_only_public_auctions_link_to_their_page(): void
    {
        $this->visit()
            ->assertSee('href="'.route('auctions.show', 1).'"', false)
            ->assertDontSee('href="'.route('auctions.show', 10).'"', false);
    }

    public function test_filters_by_status_category_and_search(): void
    {
        $this->visit(['status' => 'stopped'])
            ->assertSee('Teak Coffee Table')
            ->assertDontSee('Seiko Presage Automatic');

        $this->flushSession();
        $this->visit(['category' => 5])
            ->assertSee('Fender Stratocaster Mexico')
            ->assertSee('Box of Jazz Vinyl LPs')
            ->assertDontSee('Seiko Presage Automatic');

        $this->flushSession();
        $this->visit(['q' => 'vinyl'])
            ->assertSee('Box of Jazz Vinyl LPs')
            ->assertDontSee('Seiko Presage Automatic');

        $this->flushSession();
        $this->visit(['q' => '#10', 'status' => 'active'])
            ->assertDontSee('Teak Coffee Table')
            ->assertSee('No auctions found.');
    }

    public function test_invalid_filters_are_ignored_without_errors(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([
            ['status' => 'unknown'],
            ['status' => ['active']],
            ['category' => 'abc'],
            ['category' => '99999999999'],
            ['q' => ['x']],
            ['q' => str_repeat('a', 256)],
            ['q' => "a\0b"],
            ['q' => "\xFF"],
        ] as $query) {
            $this->actingAs($admin)
                ->get(route('admin.auctions.index', $query))
                ->assertOk()
                ->assertSee('role="alert"', false)
                ->assertViewHas('auctions', fn ($auctions) => $auctions->total() === Auction::count());
        }

        foreach (['abc', '-1', '9223372036854775807'] as $page) {
            $this->actingAs($admin)->get(route('admin.auctions.index', ['page' => $page]))->assertOk();
        }
    }

    public function test_pagination_keeps_the_filters(): void
    {
        Auction::factory()->count(21)->create(['status' => 'draft']);

        $this->visit(['status' => 'draft'])
            ->assertViewHas('auctions', fn ($auctions) => $auctions->count() === 20)
            ->assertSee(route('admin.auctions.index', ['status' => 'draft', 'page' => 2]));
    }
}
    