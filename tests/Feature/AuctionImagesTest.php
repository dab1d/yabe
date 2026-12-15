<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Auction images: upload when creating, add/remove when editing, files cleaned up on delete
class AuctionImagesTest extends TestCase
{
    use DatabaseTransactions;

    private const TINY_JPEG = '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AVN//2Q==';

    private function jpeg(string $name = 'photo.jpg'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::TINY_JPEG));
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Vintage camera',
            'description' => 'A 1970s film camera.',
            'end_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'start_price' => '10.00',
            'min_increment' => '1.00',
            'item_name' => 'Camera',
            'item_description' => 'Works fine.',
            'condition' => 'used',
            'id_category' => 1,
        ], $overrides);
    }

    public function test_images_are_stored_when_creating_an_auction(): void
    {
        Storage::fake('public');

        $this->actingAs(User::findOrFail(3))
            ->post(route('auctions.store'), $this->validData([
                'images' => [$this->jpeg(), $this->jpeg('second.jpg')],
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $item = Auction::where('title', 'Vintage camera')->sole()->item;

        $this->assertCount(2, $item->images);
        foreach ($item->images as $image) {
            $this->assertStringStartsWith('auction/', $image->path);
            Storage::disk('public')->assertExists($image->path);
        }
    }

    public function test_non_image_upload_is_rejected(): void
    {
        Storage::fake('public');

        $this->actingAs(User::findOrFail(3))
            ->from(route('auctions.create'))
            ->post(route('auctions.store'), $this->validData([
                'images' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')],
            ]))
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseMissing('auction', ['title' => 'Vintage camera']);
    }

    public function test_owner_can_add_and_remove_images_when_editing(): void
    {
        Storage::fake('public');

        $auction = Auction::findOrFail(4);
        Storage::disk('public')->put('auction/old.jpg', 'old');
        $old = $auction->item->images()->create(['path' => 'auction/old.jpg']);
        $before = $auction->item->images()->count();

        $this->actingAs(User::findOrFail(4))
            ->put(route('auctions.update', $auction), $this->validData([
                'images' => [$this->jpeg()],
                'remove_images' => [$old->id],
            ]))
            ->assertRedirect(route('auctions.show', $auction))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('image', ['id' => $old->id]);
        Storage::disk('public')->assertMissing('auction/old.jpg');

        $paths = $auction->item->fresh()->images->pluck('path');
        $this->assertCount($before, $paths);
        $this->assertNotContains('auction/old.jpg', $paths);
    }

    public function test_deleting_an_auction_removes_its_image_files(): void
    {
        Storage::fake('public');

        $auction = Auction::findOrFail(4);
        Storage::disk('public')->put('auction/gone.jpg', 'gone');
        $auction->item->images()->create(['path' => 'auction/gone.jpg']);

        $this->actingAs(User::findOrFail(4))
            ->delete(route('auctions.destroy', $auction))
            ->assertRedirect(route('home'));

        Storage::disk('public')->assertMissing('auction/gone.jpg');
        $this->assertDatabaseMissing('image', ['path' => 'auction/gone.jpg']);
        $this->assertDatabaseMissing('auction', ['id' => $auction->id]);
    }
}
