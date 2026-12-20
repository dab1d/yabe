<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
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
}
