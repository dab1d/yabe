<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// US06 / FR.023: authenticated user uploads a profile picture
class ProfilePictureTest extends TestCase
{
    use DatabaseTransactions;

    private const TINY_JPEG = '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AVN//2Q==';

    private function jpeg(string $name = 'avatar.jpg', string $content = self::TINY_JPEG): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode($content));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $user = User::factory()->member()->create();

        $this->post(route('users.profilePicture.store', $user), [
            'profile_picture' => $this->jpeg(),
        ])->assertRedirect('/login');

        $this->assertNull($user->fresh()->profile_picture);
    }

    public function test_another_user_cannot_upload_a_profile_picture(): void
    {
        $owner = User::factory()->member()->create();
        $other = User::factory()->member()->create();

        $this->actingAs($other)
            ->post(route('users.profilePicture.store', $owner), [
                'profile_picture' => $this->jpeg(),
            ])->assertForbidden();

        $this->assertNull($owner->fresh()->profile_picture);
    }

    public function test_owner_can_upload_a_profile_picture(): void
    {
        Storage::fake('public');
        $user = User::factory()->member()->create();

        $this->actingAs($user)
            ->post(route('users.profilePicture.store', $user), [
                'profile_picture' => $this->jpeg(),
            ])
            ->assertRedirect(route('users.show', $user));

        $path = $user->fresh()->profile_picture;
        $this->assertNotNull($path);
        $this->assertStringStartsWith('profile/', $path);
        $this->assertStringEndsWith('.jpg', $path);
        Storage::disk('public')->assertExists($path);

        $this->get(route('users.show', $user))
            ->assertOk()
            ->assertSee(Storage::url($path), false);
    }

    public function test_uploading_a_new_picture_deletes_the_old_one(): void
    {
        Storage::fake('public');
        $user = User::factory()->member()->create();

        $this->actingAs($user)->post(route('users.profilePicture.store', $user), [
            'profile_picture' => $this->jpeg(),
        ]);
        $oldPath = $user->fresh()->profile_picture;

        $this->actingAs($user)->post(route('users.profilePicture.store', $user), [
            'profile_picture' => $this->jpeg(),
        ]);
        $newPath = $user->fresh()->profile_picture;

        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
    }

    public function test_non_image_upload_is_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->member()->create();

        $this->actingAs($user)
            ->from(route('users.show', $user))
            ->post(route('users.profilePicture.store', $user), [
                'profile_picture' => UploadedFile::fake()->createWithContent('notes.pdf', "%PDF-1.4\n"),
            ])
            ->assertSessionHasErrors('profile_picture');

        $this->assertNull($user->fresh()->profile_picture);
        $this->assertSame([], Storage::disk('public')->allFiles('profile'));
    }

    public function test_oversized_upload_is_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->member()->create();

        // A tiny JPEG padded past the 2 MB limit; fileinfo still detects it as a JPEG.
        $big = UploadedFile::fake()->createWithContent(
            'big.jpg',
            base64_decode(self::TINY_JPEG) . str_repeat('0', 3 * 1024 * 1024)
        );

        $this->actingAs($user)
            ->from(route('users.show', $user))
            ->post(route('users.profilePicture.store', $user), [
                'profile_picture' => $big,
            ])->assertSessionHasErrors('profile_picture');

        $this->assertNull($user->fresh()->profile_picture);
    }

    public function test_profile_without_a_picture_shows_the_default_avatar(): void
    {
        $user = User::factory()->member()->create(['profile_picture' => null]);

        $this->get(route('users.show', $user))
            ->assertOk()
            ->assertSee(asset('images/default-avatar.jpg'), false);
    }

    public function test_deleting_the_account_removes_the_picture_from_disk(): void
    {
        Storage::fake('public');
        $user = User::factory()->member()->create();

        $this->actingAs($user)->post(route('users.profilePicture.store', $user), [
            'profile_picture' => $this->jpeg(),
        ]);
        $path = $user->fresh()->profile_picture;
        Storage::disk('public')->assertExists($path);

        $this->flushSession()
            ->actingAs($user)
            ->delete(route('users.destroy', $user), ['delete_password' => 'password'])
            ->assertRedirect(route('home'));

        $this->assertNull($user->fresh()->profile_picture);
        Storage::disk('public')->assertMissing($path);
    }
}
