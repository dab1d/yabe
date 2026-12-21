<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// US27 / FR.052: invalid input shows a clear message next to the field it is about
class ContextualErrorMessagesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_form_error_is_shown_next_to_the_field_and_linked_to_it(): void
    {
        $this->from(route('register'))
            ->followingRedirects()
            ->post(route('register'), [
                'name' => 'New member',
                'email' => 'not-an-email',
                'password' => 'strong-pass1!',
                'password_confirmation' => 'strong-pass1!',
            ])
            ->assertOk()
            ->assertSee('id="email-error"', false)
            ->assertSee('role="alert"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="email-error"', false)
            ->assertSee('The email field must be a valid email address.');
    }

    public function test_home_search_tells_why_an_invalid_filter_was_ignored(): void
    {
        $this->get(route('home', ['category' => 'abc']))
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('The category field must be an integer.');
    }

    public function test_tampered_photo_ids_on_edit_show_a_message_instead_of_an_error_page(): void
    {
        $owner = User::findOrFail(4);

        foreach (['abc', '99999999999', '-1'] as $id) {
            $this->actingAs($owner)
                ->from(route('auctions.edit', 4))
                ->followingRedirects()
                ->put(route('auctions.update', 4), [
                    'title' => 'Edited bike',
                    'description' => 'New description.',
                    'end_date' => now()->addWeek()->format('Y-m-d\TH:i'),
                    'start_price' => '50.00',
                    'min_increment' => '5.00',
                    'item_name' => 'Edited item',
                    'item_description' => 'New item description.',
                    'condition' => 'new',
                    'id_category' => 2,
                    'remove_images' => [$id],
                ])
                ->assertOk()
                ->assertSee('Only the photos of this auction can be removed.');
        }

        $this->assertDatabaseMissing('auction', ['id' => 4, 'title' => 'Edited bike']);
    }
}
