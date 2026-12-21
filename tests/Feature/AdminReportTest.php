<?php

namespace Tests\Feature;

use App\Events\AuctionStoppedNotification;
use App\Models\Auction;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.reports.index'))
            ->assertRedirect(route('login'));
    }

    public function test_member_is_forbidden_from_reviewing_reports(): void
    {
        $this->actingAs(User::factory()->member()->create())
            ->get(route('admin.reports.index'))
            ->assertForbidden();
    }

    public function test_admin_sees_pending_reports_and_can_filter_by_status(): void
    {
        $pending = Report::query()->create([
            'reason' => 'Pending report description.',
            'id_author' => 4,
            'id_auction' => 1,
        ]);
        $resolved = Report::query()->create([
            'reason' => 'Resolved report description.',
            'status' => 'resolved',
            'id_author' => 4,
            'id_auction' => 2,
            'id_admin' => 1,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertViewIs('admin.reports.index')
            ->assertSee($pending->reason)
            ->assertSee(route('admin.reports.resolve', $pending))
            ->assertSee(route('admin.reports.dismiss', $pending))
            ->assertDontSee($resolved->reason);

        $this->get(route('admin.reports.index', ['status' => 'resolved']))
            ->assertOk()
            ->assertSee($resolved->reason)
            ->assertDontSee($pending->reason);

        $this->get(route('admin.reports.index', ['status' => 'all']))
            ->assertOk()
            ->assertSee($pending->reason)
            ->assertSee($resolved->reason);
    }

    public function test_admin_can_resolve_a_pending_report(): void
    {
        $report = Report::query()->create([
            'reason' => 'This item is misrepresented.',
            'id_author' => 4,
            'id_auction' => 1,
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.reports.resolve', $report))
            ->assertRedirect(route('admin.reports.index'))
            ->assertSessionHas('success', 'Report resolved.');

        $this->assertDatabaseHas('report', [
            'id' => $report->id,
            'status' => 'resolved',
            'id_admin' => $admin->id,
        ]);
    }

    public function test_admin_can_dismiss_a_pending_report(): void
    {
        $report = Report::query()->create([
            'reason' => 'This report is unfounded.',
            'id_author' => 4,
            'id_auction' => 1,
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.reports.dismiss', $report))
            ->assertRedirect(route('admin.reports.index'))
            ->assertSessionHas('success', 'Report dismissed.');

        $this->assertDatabaseHas('report', [
            'id' => $report->id,
            'status' => 'dismissed',
            'id_admin' => $admin->id,
        ]);
    }

    public function test_closed_reports_cannot_be_reviewed_again(): void
    {
        $report = Report::query()->create([
            'reason' => 'Already resolved.',
            'status' => 'resolved',
            'id_author' => 4,
            'id_auction' => 1,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.reports.dismiss', $report))
            ->assertRedirect(route('admin.reports.index'))
            ->assertSessionHasErrors('report');

        $this->assertDatabaseHas('report', [
            'id' => $report->id,
            'status' => 'resolved',
            'id_admin' => null,
        ]);
    }

    public function test_admin_dashboard_links_to_reports(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.index'))
            ->assertSee('href="'.route('admin.reports.index').'"', false)
            ->assertSee('Review reports');
    }

    public function test_invalid_status_filter_is_reported_and_defaults_to_pending(): void
    {
        $pending = Report::query()->create([
            'reason' => 'Pending report description.',
            'id_author' => 4,
            'id_auction' => 1,
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['status' => 'unknown']))
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee($pending->reason);
    }

    public function test_pending_report_offers_stop_and_block_actions(): void
    {
        $owner = User::factory()->member()->create();
        $auction = Auction::factory()->create(['id_owner' => $owner->id]);
        $this->reportOn($auction);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee(route('admin.auctions.stop', $auction))
            ->assertSee(route('admin.users.block', $owner))
            ->assertSee(route('users.show', $owner));
    }

    public function test_admin_stops_the_reported_auction_and_returns_to_reports(): void
    {
        Event::fake([AuctionStoppedNotification::class]);
        $auction = Auction::factory()->create();
        $this->reportOn($auction);

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.reports.index'))
            ->post(route('admin.auctions.stop', $auction))
            ->assertRedirect(route('admin.reports.index'))
            ->assertSessionHas('success');

        $this->assertSame('stopped', $auction->fresh()->status);
    }

    public function test_admin_blocks_the_seller_and_returns_to_reports(): void
    {
        $owner = User::factory()->member()->create();
        $this->reportOn(Auction::factory()->create(['id_owner' => $owner->id]));

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.reports.index'))
            ->post(route('admin.users.block', $owner))
            ->assertRedirect(route('admin.reports.index'))
            ->assertSessionHas('success');

        $this->assertTrue($owner->fresh()->is_blocked);
    }

    public function test_actions_are_hidden_for_a_stopped_auction_and_a_blocked_seller(): void
    {
        $owner = User::factory()->member()->create(['is_blocked' => true]);
        $auction = Auction::factory()->create(['id_owner' => $owner->id, 'status' => 'stopped']);
        $this->reportOn($auction);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertDontSee(route('admin.auctions.stop', $auction))
            ->assertDontSee(route('admin.users.block', $owner));
    }

    private function reportOn(Auction $auction): Report
    {
        return Report::query()->create([
            'reason' => 'Reported for review.',
            'id_author' => 4,
            'id_auction' => $auction->id,
        ]);
    }

    // a huge page used to overflow the pagination offset (500)
    public function test_invalid_or_huge_page_numbers_do_not_break_the_list(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['abc', '-1', '0', '9223372036854775807', '99999999999999999999'] as $page) {
            $this->actingAs($admin)
                ->get(route('admin.reports.index', ['page' => $page]))
                ->assertOk();
        }
    }
}
