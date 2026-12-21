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
        $this->assertStringStartsWith('profile/'.$user->id.'/', $path);
        $this->assertStringEndsWith('.jpg', $path);
        Storage::disk('public')->assertExists($path);

        $this->get(route('users.show', $user))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($path), false);
    }

    public function test_uploading_a_new_picture_deletes_the_old_one(): void
    {
        Storage::fake('public');
        $user = User::factory()->member()->create();

        $this->actingAs($user)->post(route('users.profilePicture.store', $user), [
            'profile_picture' => $this->jpeg(),
        ]);
        $oldPath = $user->fresh()->profile_picture;

        $newPath = $user->getConnection()->transaction(function () use ($user, $oldPath) {
            $this->actingAs($user)->post(route('users.profilePicture.store', $user), [
                'profile_picture' => $this->jpeg(),
            ])->assertRedirect(route('users.show', $user));

            Storage::disk('public')->assertExists($oldPath);

            return $user->fresh()->profile_picture;
        });

        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
    }

    public function test_rolling_back_a_picture_replacement_keeps_the_old_picture(): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->member()->create();
        $oldPath = $this->jpeg()->store($user->avatarDirectory(), 'public');
        $newPath = $this->jpeg()->store($user->avatarDirectory(), 'public');
        $user->update(['profile_picture' => $oldPath]);

        $connection = $user->getConnection();
        $connection->beginTransaction();
        try {
            $this->assertSame($oldPath, $user->replaceProfilePicture($newPath));
            $this->assertSame($newPath, $user->fresh()->profile_picture);
            $disk->assertExists([$oldPath, $newPath]);
        } finally {
            $connection->rollBack();
        }

        $this->assertSame($oldPath, $user->fresh()->profile_picture);
        $disk->assertExists($oldPath);
        $disk->assertMissing($newPath);
    }

    public function test_upload_cleans_up_the_new_file_if_the_account_has_been_blocked(): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->member()->create();
        $oldPath = $this->jpeg()->store($user->avatarDirectory(), 'public');
        $user->update(['profile_picture' => $oldPath]);

        $this->actingAs($user);
        User::query()->whereKey($user->getKey())->update(['is_blocked' => true]);

        $this->post(route('users.profilePicture.store', $user), [
            'profile_picture' => $this->jpeg(),
        ])->assertForbidden();

        $this->assertSame($oldPath, $user->fresh()->profile_picture);
        $this->assertSame([$oldPath], $disk->allFiles($user->avatarDirectory()));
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

    public function test_missing_file_is_rejected_and_keeps_the_existing_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->member()->create();

        $this->actingAs($user)->post(route('users.profilePicture.store', $user), [
            'profile_picture' => $this->jpeg(),
        ]);
        $original = $user->fresh()->profile_picture;

        $this->actingAs($user)
            ->from(route('users.show', $user))
            ->post(route('users.profilePicture.store', $user), [])
            ->assertSessionHasErrors('profile_picture');

        $this->assertSame($original, $user->fresh()->profile_picture);
        Storage::disk('public')->assertExists($original);
    }

    public function test_invalid_upload_changes_nothing_and_keeps_the_existing_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->member()->create();

        $this->actingAs($user)->post(route('users.profilePicture.store', $user), [
            'profile_picture' => $this->jpeg(),
        ]);
        $original = $user->fresh()->profile_picture;

        $this->actingAs($user)
            ->from(route('users.show', $user))
            ->post(route('users.profilePicture.store', $user), [
                'profile_picture' => UploadedFile::fake()->createWithContent('notes.pdf', "%PDF-1.4\n"),
            ])
            ->assertSessionHasErrors('profile_picture');

        $this->assertSame($original, $user->fresh()->profile_picture);
        Storage::disk('public')->assertExists($original);
    }

    public function test_avatar_can_be_uploaded_through_r117_route(): void
    {
        Storage::fake('public');
        $user = User::factory()->member()->create();

        $this->actingAs($user)
            ->post("/users/{$user->id}/avatar", [
                'profile_picture' => $this->jpeg(),
            ])
            ->assertRedirect(route('users.show', $user));

        $this->assertNotNull($user->fresh()->profile_picture);
    }

    public function test_edit_profile_page_has_an_avatar_update_form_using_r117(): void
    {
        $user = User::factory()->member()->create();

        $this->actingAs($user)
            ->get(route('users.edit', $user))
            ->assertOk()
            ->assertSee('action="'.route('users.profilePicture.store', $user).'"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('Update Profile Picture');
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
