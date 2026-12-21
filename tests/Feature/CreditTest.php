<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CreditTest extends TestCase
{
    use DatabaseTransactions;

    public function test_both_credit_routes_require_the_member_who_owns_the_account(): void
    {
        $owner = User::factory()->member()->create();
        $other = User::factory()->member()->create();

        $this->get(route('users.credit', $owner))->assertRedirect(route('login'));
        $this->post(route('users.deposits.store', $owner), ['amount' => '10'])
            ->assertRedirect(route('login'));

        $this->actingAs($other)->get(route('users.credit', $owner))->assertForbidden();
        $this->post(route('users.deposits.store', $owner), ['amount' => '10'])->assertForbidden();
    }

    public function test_admin_has_no_credit_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('users.credit', $admin))->assertForbidden();
        $this->post(route('users.deposits.store', $admin), ['amount' => '10'])->assertForbidden();
    }

    public function test_owner_can_add_credit_to_the_balance_shown_on_the_credit_page(): void
    {
        $owner = User::factory()->member(100)->create();
        $creditPage = route('users.credit', $owner);
        $depositRoute = route('users.deposits.store', $owner);

        $this->actingAs($owner)->get($creditPage)
            ->assertOk()->assertSee('100.00')->assertSee($depositRoute);

        $this->post($depositRoute, ['amount' => '12.34'])
            ->assertRedirect($creditPage)->assertSessionHas('success');

        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');

        $transaction = DB::table('transaction')->where('id_user', $owner->id)->sole();
        $this->assertSame('12.34', $transaction->amount);
        $this->assertDatabaseHas('deposit', ['id_transaction' => $transaction->id]);
        $this->get($creditPage)->assertOk()->assertSee('112.34');
    }

    public function test_invalid_deposits_leave_the_balance_and_transaction_history_unchanged(): void
    {
        $owner = User::factory()->member(100)->create();
        $creditPage = route('users.credit', $owner);

        $this->actingAs($owner)->from($creditPage);

        foreach (['', 'zero', '0', '-1', '0.001', '10000000000.00'] as $amount) {
            $this->post(route('users.deposits.store', $owner), ['amount' => $amount])
                ->assertRedirect($creditPage)->assertSessionHasErrors('amount');
        }

        $this->assertDatabaseMissing('transaction', ['id_user' => $owner->id]);
        $this->assertSame('100.00', $owner->authenticatedUser->credit_balance);
    }

    public function test_deposit_that_exceeds_the_maximum_balance_returns_a_form_error(): void
    {
        $owner = User::factory()->member(9999999999)->create();
        $creditPage = route('users.credit', $owner);

        $this->actingAs($owner)->from($creditPage)
            ->post(route('users.deposits.store', $owner), ['amount' => '1.00'])
            ->assertRedirect($creditPage)
            ->assertSessionHasErrors(['amount' => 'This deposit would exceed the maximum account balance.']);
    }

    public function test_deposit_error_without_referer_redirects_to_credit_page(): void
    {
        $owner = User::factory()->member(9999999999)->create();
        $creditPage = route('users.credit', $owner);

        $this->actingAs($owner)
            ->post(route('users.deposits.store', $owner), ['amount' => '1.00'])
            ->assertRedirect($creditPage)
            ->assertSessionHasErrors(['amount' => 'This deposit would exceed the maximum account balance.']);
    }
}
