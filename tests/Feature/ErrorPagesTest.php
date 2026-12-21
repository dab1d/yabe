<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

// TR.02: errors show the site's own pages instead of Laravel's defaults
class ErrorPagesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_missing_auction_shows_the_404_page(): void
    {
        $this->get(route('auctions.show', 999999))
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Back to the home page')
            ->assertSee('yabe²');
    }

    public function test_member_on_an_admin_page_sees_the_403_page(): void
    {
        $this->actingAs(User::factory()->member()->create())
            ->get(route('admin.index'))
            ->assertForbidden()
            ->assertSee('Access denied')
            ->assertSee('Back to the home page');
    }

    public function test_unexpected_error_shows_the_500_page_when_debug_is_off(): void
    {
        config(['app.debug' => false]);
        Route::get('/_error-pages-test', fn () => throw new RuntimeException('Simulated failure.'));

        $this->get('/_error-pages-test')
            ->assertStatus(500)
            ->assertSee('Something went wrong')
            ->assertSee('Back to the home page')
            ->assertDontSee('Simulated failure.');
    }
}
