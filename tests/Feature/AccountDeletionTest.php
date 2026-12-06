<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\AutoBid;
use App\Models\Bid;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// US04 / R115: DELETE /users/{id} anonymizes the account (BR09)
class AccountDeletionTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->member()->create();
    }

    private function deleteAccount(User $actor, User $target, string $password = 'password')
    {
        return $this->actingAs($actor)
            ->from(route('users.edit', $target))
            ->delete(route('users.destroy', $target), ['delete_password' => $password]);
    }

    public function test_deletes_and_anonymizes_the_account(): void
    {
        $other = Auction::factory()->withItem('Zorblax lamp')->create(['id_owner' => User::factory()->member()->create()->id]);
        $bid = Bid::create(['amount' => $other->start_price, 'id_auction' => $other->id, 'id_bidder' => $this->user->id]);
        AutoBid::create(['max_amount' => $other->start_price + 50, 'id_user' => $this->user->id, 'id_auction' => $other->id]);
        $this->user->followedAuctions()->attach($other->id);
        Notification::factory()->forAuction($other)->create(['id_user' => $this->user->id]);
        $oldEmail = $this->user->email;

        $this->deleteAccount($this->user, $this->user)->assertRedirect(route('home'));
        $this->assertGuest();

        $this->user->refresh();
        $this->assertSame('Deleted user', $this->user->name);
        $this->assertNotSame($oldEmail, $this->user->email);
        $this->assertNull($this->user->profile_picture);
        $this->assertEquals(0, $this->user->authenticatedUser->credit_balance);
        $this->assertSame(0, $this->user->autoBids()->count());
        $this->assertSame(0, $this->user->followedAuctions()->count());
        $this->assertSame(0, $this->user->notifications()->count());
        // the bid history stays (BR09)
        $this->assertSame($this->user->id, $bid->fresh()->id_bidder);

        $this->post(route('login'), ['email' => $oldEmail, 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_wrong_password_keeps_the_account(): void
    {
        $this->deleteAccount($this->user, $this->user, 'wrong')->assertSessionHasErrors('delete_password');

        $this->assertNotSame('Deleted user', $this->user->fresh()->name);
    }

    public function test_active_auction_blocks_deletion(): void
    {
        Auction::factory()->withItem('Zorblax lamp')->create(['id_owner' => $this->user->id]);

        $this->deleteAccount($this->user, $this->user)->assertSessionHasErrors('delete_account');

        $this->assertNotSame('Deleted user', $this->user->fresh()->name);
        $this->assertAuthenticatedAs($this->user);
    }

    // admins deleting accounts is US23
    public function test_only_the_member_can_delete_their_own_account(): void
    {
        $this->deleteAccount(User::factory()->member()->create(), $this->user)->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->deleteAccount($admin, $admin)->assertForbidden();
        $this->deleteAccount($admin, $this->user)->assertForbidden();
    }
}
