<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportAuctionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post(route('auctions.report', 1), ['reason' => 'Suspicious item.'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseMissing('report', ['reason' => 'Suspicious item.']);
    }

    public function test_member_can_report_a_public_auction(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->post(route('auctions.report', 1), ['reason' => 'The description does not match the photos.'])
            ->assertRedirect(route('auctions.show', 1))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('report', [
            'reason' => 'The description does not match the photos.',
            'status' => 'pending',
            'id_author' => 4,
            'id_auction' => 1,
        ]);
    }

    public function test_owner_cannot_report_their_own_auction(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->post(route('auctions.report', 1), ['reason' => 'Suspicious item.'])
            ->assertForbidden();

        $this->assertDatabaseMissing('report', ['id_author' => 3, 'id_auction' => 1]);
    }

    public function test_admin_cannot_report(): void
    {
        $this->actingAs(User::findOrFail(1))
            ->post(route('auctions.report', 1), ['reason' => 'Suspicious item.'])
            ->assertForbidden();
    }

    public function test_non_public_auctions_cannot_be_reported(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->post(route('auctions.report', 9), ['reason' => 'Suspicious item.'])
            ->assertForbidden();

        $this->actingAs(User::findOrFail(4))
            ->post(route('auctions.report', 10), ['reason' => 'Suspicious item.'])
            ->assertForbidden();
    }

    public function test_reason_is_required_and_has_a_maximum_length(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->post(route('auctions.report', 1), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs(User::findOrFail(4))
            ->post(route('auctions.report', 1), ['reason' => str_repeat('a', 2001)])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseMissing('report', ['id_author' => 4, 'id_auction' => 1]);
    }

    public function test_a_pending_report_cannot_be_submitted_twice(): void
    {
        $this->actingAs(User::findOrFail(8))
            ->post(route('auctions.report', 5), ['reason' => 'Still suspicious.'])
            ->assertRedirect(route('auctions.show', 5))
            ->assertSessionHasErrors('reason');

        $this->assertSame(1, DB::table('report')->where(['id_author' => 8, 'id_auction' => 5, 'status' => 'pending'])->count());
    }

    public function test_report_form_is_open_when_it_has_an_error(): void
    {
        $response = $this->actingAs(User::findOrFail(8))
            ->followingRedirects()
            ->post(route('auctions.report', 5), ['reason' => 'Still suspicious.'])
            ->assertSee('You have already reported this auction.');

        $this->assertMatchesRegularExpression('/<details[^>]*\bopen\b/', $response->getContent());
    }

    public function test_a_resolved_report_allows_a_new_one(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->post(route('auctions.report', 2), ['reason' => 'The problem happened again.'])
            ->assertRedirect(route('auctions.show', 2))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('report', [
            'reason' => 'The problem happened again.',
            'status' => 'pending',
            'id_author' => 4,
            'id_auction' => 2,
        ]);
    }

    public function test_report_form_is_only_shown_to_eligible_members(): void
    {
        $this->get(route('auctions.show', 1))
            ->assertDontSee('Report this auction');

        $this->actingAs(User::findOrFail(4))
            ->get(route('auctions.show', 1))
            ->assertSee('Report this auction')
            ->assertSee(route('auctions.report', 1))
            ->assertSee('placeholder="Explain why this auction should be reviewed"', false);

        // the owner and admins cannot report
        $this->actingAs(User::findOrFail(3))
            ->get(route('auctions.show', 1))
            ->assertDontSee('Report this auction');

        $this->actingAs(User::findOrFail(1))
            ->get(route('auctions.show', 1))
            ->assertDontSee('Report this auction');
    }
}
