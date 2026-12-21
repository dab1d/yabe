<?php

namespace Tests\Feature;

use App\Events\AuctionStoppedNotification;
use App\Models\Auction;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AdminPermissionEnforcementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_without_manage_users_cannot_manage_users(): void
    {
        $admin = User::factory()->admin(['manageAuctions', 'manageAdmins'])->create();
        $member = User::factory()->member()->create([
            'name' => 'Enforced Member',
            'email' => 'enforced.member@example.com',
        ]);
        $blocked = User::factory()->member()->create(['is_blocked' => true]);

        $this->actingAs($admin)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.show', $member))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'account_type' => 'member',
            'name' => 'Should Not Exist',
            'email' => 'should.not.exist@example.com',
            'password' => 'secret123!',
            'password_confirmation' => 'secret123!',
        ])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.edit', $member))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.users.update', $member), [
            'name' => 'Changed Name',
            'email' => 'changed@example.com',
        ])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.users.block', $member))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.users.unblock', $blocked))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.users.destroy', $member))->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'should.not.exist@example.com']);
        $this->assertDatabaseHas('users', [
            'id' => $member->id,
            'name' => 'Enforced Member',
            'email' => 'enforced.member@example.com',
            'is_blocked' => false,
        ]);
        $this->assertTrue($blocked->fresh()->is_blocked);
    }

    public function test_admin_with_manage_users_can_manage_users(): void
    {
        $admin = User::factory()->admin(['manageUsers'])->create();
        $member = User::factory()->member()->create();

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)
            ->from(route('users.show', $member))
            ->post(route('admin.users.block', $member))
            ->assertRedirect(route('users.show', $member));

        $this->assertTrue($member->fresh()->is_blocked);
    }

    public function test_admin_without_manage_auctions_cannot_manage_auctions_or_reports(): void
    {
        $admin = User::factory()->admin(['manageUsers', 'manageAdmins'])->create();
        $auction = Auction::factory()->create(['status' => 'active']);
        $report = Report::query()->create([
            'reason' => 'Pending report description.',
            'id_author' => 4,
            'id_auction' => 1,
        ]);

        $this->actingAs($admin)->get(route('admin.auctions.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.auctions.stop', $auction))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.reports.resolve', $report))->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.reports.dismiss', $report))->assertForbidden();

        $this->assertSame('active', $auction->fresh()->status);
        $this->assertDatabaseHas('report', [
            'id' => $report->id,
            'status' => 'pending',
            'id_admin' => null,
        ]);
    }

    public function test_admin_with_manage_auctions_can_manage_auctions_and_reports(): void
    {
        Event::fake([AuctionStoppedNotification::class]);

        $admin = User::factory()->admin(['manageAuctions'])->create();
        $auction = Auction::factory()->create(['status' => 'active']);

        $this->actingAs($admin)->get(route('admin.auctions.index'))->assertOk();
        $this->actingAs($admin)->post(route('admin.auctions.stop', $auction))
            ->assertSessionHas('success');
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk();

        $this->assertSame('stopped', $auction->fresh()->status);
    }

    public function test_admin_without_manage_admins_cannot_manage_admins(): void
    {
        $admin = User::factory()->admin(['manageUsers', 'manageAuctions'])->create();
        $target = User::factory()->admin(['manageUsers'])->create();

        $this->actingAs($admin)->get(route('admin.admins.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.admins.show', $target))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.admins.show', $admin))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.admins.update', $target), [
            'permissions' => ['manageAuctions'],
        ])->assertForbidden();

        $this->assertSame(['manageUsers'], $target->adminPermissions()->pluck('permission')->all());
    }

    public function test_admin_with_manage_admins_can_update_another_admins_permissions(): void
    {
        $admin = User::factory()->admin(['manageAdmins'])->create();
        $target = User::factory()->admin(['manageUsers'])->create();

        $this->actingAs($admin)->get(route('admin.admins.index'))->assertOk();
        $this->actingAs($admin)->put(route('admin.admins.update', $target), [
            'permissions' => ['manageAdmins', 'manageAuctions'],
        ])->assertRedirect(route('admin.admins.show', $target));

        $saved = $target->adminPermissions()->pluck('permission')->sort()->values()->all();
        $this->assertSame(['manageAdmins', 'manageAuctions'], $saved);
    }

    public function test_admin_without_permissions_can_only_enter_the_admin_area(): void
    {
        $admin = User::factory()->admin([])->create();

        $this->actingAs($admin)->get(route('admin.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.auctions.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.admins.index'))->assertForbidden();
    }
}
