<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// US20 / FR.042: admins edit a member's name and e-mail (R505, R506)
class AdminEditUserTest extends TestCase
{
    use DatabaseTransactions;

    private function validData(array $overrides = []): array
    {
        return array_merge(['name' => 'Corrected Name', 'email' => 'Corrected@Example.com'], $overrides);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $member = User::factory()->member()->create();

        $this->get(route('admin.users.edit', $member))->assertRedirect(route('login'));
        $this->put(route('admin.users.update', $member), $this->validData())->assertRedirect(route('login'));

        $this->assertDatabaseMissing('users', ['id' => $member->id, 'name' => 'Corrected Name']);
    }

    public function test_non_admin_user_gets_403(): void
    {
        $member = User::factory()->member()->create();
        $other = User::factory()->member()->create();

        $this->actingAs($other)->get(route('admin.users.edit', $member))->assertForbidden();
        $this->actingAs($other)->put(route('admin.users.update', $member), $this->validData())->assertForbidden();

        $this->assertDatabaseMissing('users', ['id' => $member->id, 'name' => 'Corrected Name']);
    }

    public function test_admin_sees_the_form_filled_with_the_current_details(): void
    {
        $member = User::factory()->member()->create(['name' => 'Original Name', 'email' => 'original@example.com']);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.users.edit', $member))
            ->assertOk()
            ->assertSee('value="Original Name"', false)
            ->assertSee('value="original@example.com"', false)
            ->assertSee(route('admin.users.update', $member))
            ->assertDontSee('name="password"', false);
    }

    public function test_valid_data_updates_the_account(): void
    {
        $member = User::factory()->member()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.users.update', $member), $this->validData())
            ->assertRedirect(route('admin.users.show', $member))
            ->assertSessionHas('success');

        // e-mails are stored in lower case, like on sign-up
        $this->assertDatabaseHas('users', ['id' => $member->id, 'name' => 'Corrected Name', 'email' => 'corrected@example.com']);
    }

    #[DataProvider('invalidData')]
    public function test_invalid_data_returns_validation_errors_and_changes_nothing(array $data, string $field): void
    {
        $member = User::factory()->member()->create(['name' => 'Original Name', 'email' => 'original@example.com']);
        User::factory()->member()->create(['email' => 'taken@example.com']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.users.update', $member), $this->validData($data))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseHas('users', ['id' => $member->id, 'name' => 'Original Name', 'email' => 'original@example.com']);
    }

    public static function invalidData(): array
    {
        return [
            'empty name' => [['name' => ''], 'name'],
            'name too long' => [['name' => str_repeat('a', 251)], 'name'],
            'invalid e-mail' => [['email' => 'not-an-email'], 'email'],
            'e-mail already used' => [['email' => 'Taken@example.com'], 'email'],
            'reserved deleted e-mail' => [['email' => 'someone@deleted.invalid'], 'email'],
        ];
    }

    public function test_other_admins_and_deleted_accounts_cannot_be_edited(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $deleted = User::factory()->member()->create();
        $this->assertTrue($deleted->anonymize());

        foreach ([$otherAdmin, $deleted->fresh()] as $target) {
            $this->actingAs($admin)->get(route('admin.users.edit', $target))->assertForbidden();
            $this->actingAs($admin)->put(route('admin.users.update', $target), $this->validData())->assertForbidden();
            $this->assertDatabaseMissing('users', ['id' => $target->id, 'name' => 'Corrected Name']);
        }
    }

    public function test_account_details_page_links_to_the_edit_form_only_for_members(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->member()->create();

        $this->actingAs($admin)->get(route('admin.users.show', $member))
            ->assertOk()
            ->assertSee(route('admin.users.edit', $member));
        $this->actingAs($admin)->get(route('admin.users.show', $admin))
            ->assertOk()
            ->assertDontSee(route('admin.users.edit', $admin));
    }
}
