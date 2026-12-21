<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreateAuctionTest extends TestCase
{
    // Rollback after each test so the created auctions don't leak into HomeTest.
    use DatabaseTransactions;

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

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('auctions.create'))->assertRedirect(route('login'));
        $this->post(route('auctions.store'), $this->validData())->assertRedirect(route('login'));
    }

    public function test_user_sees_form_with_categories(): void
    {
        $this->actingAs(User::findOrFail(3))
            ->get(route('auctions.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="images[]"', false)
            ->assertSee('name="id_category"', false)
            ->assertSee('placeholder="e.g. Vintage camera"', false)
            ->assertSee('placeholder="Describe the auction and its terms"', false)
            ->assertSee('placeholder="e.g. 10.00"', false)
            ->assertSee('placeholder="e.g. 1.00"', false)
            ->assertSee('placeholder="e.g. 50.00"', false)
            ->assertSee('placeholder="e.g. 100.00"', false)
            ->assertSee('id="end_date-hint"', false)
            ->assertSee('id="start_price-hint"', false)
            ->assertSee('id="min_increment-hint"', false)
            ->assertSee('id="reserve_price-hint"', false)
            ->assertSee('id="buy_now_price-hint"', false)
            ->assertSee('placeholder="e.g. Seiko wristwatch"', false)
            ->assertSee('placeholder="Describe item condition and features"', false)
            ->assertSee('Choose…');
    }

    public function test_user_creates_auction_and_item(): void
    {
        $user = User::findOrFail(3);

        $response = $this->actingAs($user)->post(route('auctions.store'), $this->validData());

        $this->assertDatabaseHas('auction', [
            'title' => 'Vintage camera',
            'id_owner' => $user->id,
            'status' => 'active',
            'reserve_price' => null,
        ]);
        $this->assertDatabaseHas('item', ['name' => 'Camera', 'condition' => 'used', 'id_category' => 1]);
        $response->assertRedirect()->assertSessionHas('success');
    }

    public function test_user_creates_auction_with_photos_in_upload_order(): void
    {
        $disk = Storage::fake('public');
        $cover = file_get_contents(public_path('uploads/items/seiko_1.jpg'));
        $second = file_get_contents(public_path('uploads/items/pc_1.jpg'));

        $response = $this->actingAs(User::findOrFail(3))->post(route('auctions.store'), $this->validData([
            'images' => [
                UploadedFile::fake()->createWithContent('cover.jpg', $cover),
                UploadedFile::fake()->createWithContent('second.jpg', $second),
            ],
        ]));

        $auction = Auction::with('item.images')->where('title', 'Vintage camera')->sole();
        $response->assertRedirect(route('auctions.show', $auction))->assertSessionHas('success');

        $images = $auction->item->images;
        $this->assertCount(2, $images);
        $this->assertSame($cover, $disk->get($images[0]->path));
        $this->assertSame($second, $disk->get($images[1]->path));
        $this->assertSame($disk->url($images[0]->path), $auction->coverImageUrl());
    }

    public function test_non_image_attachment_creates_no_auction_or_files(): void
    {
        $disk = Storage::fake('public');

        $this->actingAs(User::findOrFail(3))
            ->from(route('auctions.create'))
            ->post(route('auctions.store'), $this->validData([
                'images' => [UploadedFile::fake()->createWithContent('notes.txt', 'Not an image.')],
            ]))
            ->assertRedirect(route('auctions.create'))
            ->assertSessionHasErrors('images.0');

        $this->assertDatabaseMissing('auction', ['title' => 'Vintage camera']);
        $this->assertSame([], $disk->allFiles('auction'));
    }

    public function test_invalid_data_creates_nothing(): void
    {
        $before = \DB::table('auction')->count();

        $this->actingAs(User::findOrFail(3))
            ->from(route('auctions.create'))
            ->post(route('auctions.store'), $this->validData([
                'start_price' => '0',
                'buy_now_price' => '5',      // not above start price
                'condition' => 'broken',
                'id_category' => 999999,
                'end_date' => now()->subDay()->format('Y-m-d\TH:i'),
            ]))
            ->assertRedirect(route('auctions.create'))
            ->assertSessionHasErrors(['start_price', 'condition', 'id_category', 'end_date']);

        $this->assertSame($before, \DB::table('auction')->count());
    }

    public function test_admin_cannot_create_auction(): void
    {
        $before = \DB::table('auction')->count();
        $admin = User::findOrFail(1);

        $this->actingAs($admin)->get(route('auctions.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('auctions.store'), $this->validData())->assertForbidden();

        $this->assertSame($before, \DB::table('auction')->count());
    }

    public function test_price_out_of_range_or_precision_is_rejected(): void
    {
        $before = \DB::table('auction')->count();

        $this->actingAs(User::findOrFail(3))
            ->from(route('auctions.create'))
            ->post(route('auctions.store'), $this->validData([
                'start_price' => '10000000000',  // above NUMERIC(12,2)
                'min_increment' => '1.005',      // more than 2 decimals
            ]))
            ->assertRedirect(route('auctions.create'))
            ->assertSessionHasErrors(['start_price', 'min_increment']);

        $this->assertSame($before, \DB::table('auction')->count());
    }

    public function test_end_date_needs_one_minute_margin(): void
    {
        Carbon::setTestNow('2026-11-23 15:26:30');

        try {
            $before = \DB::table('auction')->count();

            $this->actingAs(User::findOrFail(3))
                ->from(route('auctions.create'))
                ->post(route('auctions.store'), $this->validData(['end_date' => '2026-11-23T15:27']))
                ->assertRedirect(route('auctions.create'))
                ->assertSessionHasErrors('end_date');

            $this->assertSame($before, \DB::table('auction')->count());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_a_database_failure_after_the_upload_deletes_the_saved_photos(): void
    {
        $disk = Storage::fake('public');
        $photo = file_get_contents(public_path('uploads/items/seiko_1.jpg'));
        $saved = 0;
        Image::creating(function () use (&$saved): void {
            if (++$saved === 2) {
                throw new \RuntimeException('Simulated database failure.');
            }
        });

        try {
            $this->withoutExceptionHandling()
                ->actingAs(User::findOrFail(3))
                ->post(route('auctions.store'), $this->validData([
                    'images' => [
                        UploadedFile::fake()->createWithContent('first.jpg', $photo),
                        UploadedFile::fake()->createWithContent('second.jpg', $photo),
                    ],
                ]));
            $this->fail('The upload should have failed.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated database failure.', $e->getMessage());
        }

        $this->assertSame([], $disk->allFiles('auction'));
        $this->assertDatabaseMissing('auction', ['title' => 'Vintage camera']);
    }
}
