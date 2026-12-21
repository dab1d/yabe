<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// US56: seed auction 4 belongs to user 4 and has no bids; auction 1 belongs to user 3 and has bids
class EditAuctionTest extends TestCase
{
    use DatabaseTransactions;

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Edited bike',
            'description' => 'New description.',
            'end_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'start_price' => '50.00',
            'min_increment' => '5.00',
            'item_name' => 'Edited item',
            'item_description' => 'New item description.',
            'condition' => 'new',
            'id_category' => 2,
        ], $overrides);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('auctions.edit', 4))->assertRedirect(route('login'));
        $this->put(route('auctions.update', 4), $this->validData())->assertRedirect(route('login'));

        $this->assertDatabaseMissing('auction', ['id' => 4, 'title' => 'Edited bike']);
    }

    public function test_another_user_gets_403(): void
    {
        $other = User::findOrFail(3);

        $this->actingAs($other)->get(route('auctions.edit', 4))->assertForbidden();
        $this->actingAs($other)->put(route('auctions.update', 4), $this->validData())->assertForbidden();

        $this->assertDatabaseMissing('auction', ['id' => 4, 'title' => 'Edited bike']);
    }

    public function test_auction_with_bids_cannot_be_edited(): void
    {
        $owner = User::findOrFail(3);

        $this->actingAs($owner)->get(route('auctions.edit', 1))->assertForbidden();
        $this->actingAs($owner)->put(route('auctions.update', 1), $this->validData())->assertForbidden();

        $this->assertDatabaseMissing('auction', ['id' => 1, 'title' => 'Edited bike']);
    }

    public function test_closed_auctions_cannot_be_edited(): void
    {
        foreach ([10 => 7, 12 => 8] as $auctionId => $ownerId) {
            $this->assertDatabaseMissing('bid', ['id_auction' => $auctionId]);

            $owner = User::findOrFail($ownerId);

            $this->actingAs($owner)->get(route('auctions.edit', $auctionId))->assertForbidden();
            $this->actingAs($owner)
                ->put(route('auctions.update', $auctionId), $this->validData())
                ->assertForbidden();
        }

        $this->assertDatabaseHas('auction', ['id' => 10, 'title' => 'Teak Coffee Table', 'status' => 'stopped']);
        $this->assertDatabaseHas('auction', ['id' => 12, 'title' => 'Nespresso Vertuo Machine', 'status' => 'ended']);
    }

    public function test_owner_sees_the_form_filled_with_current_values(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->get(route('auctions.edit', 4))
            ->assertOk()
            ->assertSee('value="Specialized Road Bike"', false)
            ->assertSee('placeholder="e.g. Vintage camera"', false)
            ->assertSee(route('auctions.update', 4));
    }

    public function test_owner_updates_auction_and_item(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->put(route('auctions.update', 4), $this->validData())
            ->assertRedirect(route('auctions.show', 4))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('auction', ['id' => 4, 'title' => 'Edited bike', 'start_price' => 50, 'buy_now_price' => null]);
        $this->assertDatabaseHas('item', ['id_auction' => 4, 'name' => 'Edited item', 'condition' => 'new', 'id_category' => 2]);
    }

    public function test_invalid_data_returns_errors_and_changes_nothing(): void
    {
        $this->actingAs(User::findOrFail(4))
            ->from(route('auctions.edit', 4))
            ->put(route('auctions.update', 4), $this->validData(['title' => '', 'end_date' => now()->subDay()->format('Y-m-d\TH:i')]))
            ->assertRedirect(route('auctions.edit', 4))
            ->assertSessionHasErrors(['title', 'end_date']);

        $this->assertDatabaseHas('auction', ['id' => 4, 'title' => 'Specialized Road Bike']);
    }

    public function test_edit_button_is_only_shown_to_the_owner_without_bids(): void
    {
        $this->actingAs(User::findOrFail(4))->get(route('auctions.show', 4))->assertSee(route('auctions.edit', 4));
        $this->actingAs(User::findOrFail(3))->get(route('auctions.show', 4))->assertDontSee(route('auctions.edit', 4));
        $this->actingAs(User::findOrFail(3))->get(route('auctions.show', 1))->assertDontSee(route('auctions.edit', 1));
    }

    public function test_owner_adds_and_removes_photos(): void
    {
        $disk = Storage::fake('public');
        $seeded = Auction::findOrFail(4)->item->images->sole();
        $photo = file_get_contents(public_path('uploads/items/seiko_1.jpg'));

        $this->actingAs(User::findOrFail(4))
            ->put(route('auctions.update', 4), $this->validData([
                'remove_images' => [$seeded->id],
                'images' => [
                    UploadedFile::fake()->createWithContent('first.jpg', $photo),
                    UploadedFile::fake()->createWithContent('second.jpg', $photo),
                ],
            ]))
            ->assertRedirect(route('auctions.show', 4))
            ->assertSessionHas('success');

        $images = Auction::findOrFail(4)->item->images;
        $this->assertCount(2, $images);
        $this->assertDatabaseMissing('image', ['id' => $seeded->id]);
        $this->assertSame($photo, $disk->get($images[0]->path));
        // the seeded photo lives in public/, so it stays on disk
        $this->assertFileExists(public_path($seeded->path));
    }

    public function test_more_than_six_photos_in_total_are_rejected(): void
    {
        Storage::fake('public');
        $photo = file_get_contents(public_path('uploads/items/seiko_1.jpg'));
        $files = array_map(fn (int $i) => UploadedFile::fake()->createWithContent("photo{$i}.jpg", $photo), range(1, 6));

        $this->actingAs(User::findOrFail(4))
            ->put(route('auctions.update', 4), $this->validData(['images' => $files]))
            ->assertSessionHasErrors('images');

        $this->assertCount(1, Auction::findOrFail(4)->item->images);
        $this->assertDatabaseMissing('auction', ['id' => 4, 'title' => 'Edited bike']);
    }

    public function test_photos_of_another_auction_cannot_be_removed(): void
    {
        $other = Auction::findOrFail(1)->item->images->first();

        $this->actingAs(User::findOrFail(4))
            ->put(route('auctions.update', 4), $this->validData(['remove_images' => [$other->id]]))
            ->assertSessionHasErrors('remove_images.0');

        $this->assertDatabaseHas('image', ['id' => $other->id]);
    }

    public function test_edit_page_lists_current_photos_and_saving_a_draft_stays_on_it(): void
    {
        $owner = User::findOrFail(7);

        $this->actingAs($owner)
            ->get(route('auctions.edit', 9))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="images[]"', false);

        $this->actingAs($owner)
            ->put(route('auctions.update', 9), $this->validData())
            ->assertRedirect(route('auctions.edit', 9));
    }

    public function test_removed_uploaded_photos_are_deleted_from_disk_after_commit(): void
    {
        $disk = Storage::fake('public');
        $disk->put('auction/old.jpg', 'old photo');
        $old = Auction::findOrFail(4)->item->images()->create(['path' => 'auction/old.jpg']);

        $this->actingAs(User::findOrFail(4))
            ->put(route('auctions.update', 4), $this->validData(['remove_images' => [$old->id]]))
            ->assertRedirect(route('auctions.show', 4));

        $this->assertDatabaseMissing('image', ['id' => $old->id]);
        $disk->assertMissing('auction/old.jpg');
    }
}
