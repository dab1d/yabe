<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// US23 / R509: admins anonymize user accounts while preserving shared history (TRAN10)
class AdminAccountDeletionTest extends TestCase
{
    use DatabaseTransactions;

    private User $target;

    protected function setUp(): void
    {
        parent::setUp();

        $this->target = User::factory()->member()->create();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->delete(route('admin.users.destroy', $this->target))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_delete_a_user_account(): void
    {
        $member = User::factory()->member()->create();

        $this->actingAs($member)
            ->delete(route('admin.users.destroy', $this->target))
            ->assertForbidden();

        $this->assertNotSame(User::DELETED_NAME, $this->target->fresh()->name);
    }

    public function test_admin_cannot_delete_another_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $otherAdmin))
            ->assertForbidden();

        $this->assertNotSame(User::DELETED_NAME, $otherAdmin->fresh()->name);
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertForbidden();

        $this->assertNotSame(User::DELETED_NAME, $admin->fresh()->name);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_anonymizes_account_and_keeps_shared_history(): void
    {
        $auction = Auction::factory()
            ->withItem('Zorblax lamp')
            ->create(['id_owner' => User::factory()->member()->create()->id]);
        $bid = Bid::create([
            'amount' => $auction->start_price,
            'id_auction' => $auction->id,
            'id_bidder' => $this->target->id,
        ]);
        Bid::create([
            'amount' => $auction->start_price + 1,
            'id_auction' => $auction->id,
            'id_bidder' => User::factory()->member()->create()->id,
        ]);
        $admin = User::factory()->admin()->create();

        $this->flushSession()
            ->actingAs($admin)
            ->delete(route('admin.users.destroy', $this->target))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertAuthenticatedAs($admin);
        $this->assertDatabaseHas('users', [
            'id' => $this->target->id,
            'name' => User::DELETED_NAME,
            'is_blocked' => true,
        ]);
        $this->assertDatabaseHas('authenticated_user', [
            'id_user' => $this->target->id,
            'credit_balance' => 0,
        ]);
        $this->assertDatabaseHas('bid', [
            'id' => $bid->id,
            'id_bidder' => $this->target->id,
        ]);
        $this->assertDatabaseHas('auction', ['id' => $auction->id]);
    }

    public function test_admin_cannot_delete_an_already_anonymized_account(): void
    {
        $this->target->anonymize();
        $passwordHash = $this->target->fresh()->password_hash;
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $this->target))
            ->assertForbidden();

        $this->assertSame($passwordHash, $this->target->fresh()->password_hash);
    }

    public function test_active_auction_prevents_admin_deletion(): void
    {
        Auction::factory()
            ->withItem('Zorblax lamp')
            ->create(['id_owner' => $this->target->id]);
        $admin = User::factory()->admin()->create();

        $this->flushSession()
            ->actingAs($admin)
            ->delete(route('admin.users.destroy', $this->target))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors([
                'delete_account' => 'This account cannot be deleted while it owns active auctions.',
            ]);

        $this->assertNotSame(User::DELETED_NAME, $this->target->fresh()->name);
    }

    public function test_highest_bidder_prevents_admin_deletion_with_a_distinct_error(): void
    {
        $auction = Auction::factory()
            ->withItem('Zorblax lamp')
            ->create(['id_owner' => User::factory()->member()->create()->id]);
        Bid::create([
            'amount' => $auction->start_price,
            'id_auction' => $auction->id,
            'id_bidder' => $this->target->id,
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $this->target))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors([
                'delete_account' => 'This account cannot be deleted while its user is the highest bidder in an active auction.',
            ]);

        $this->assertNotSame(User::DELETED_NAME, $this->target->fresh()->name);
    }
}
