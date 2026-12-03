<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_forgot_password_page_is_for_guests_only(): void
    {
        $this->get(route('forgot-password'))->assertOk()->assertViewIs('auth.forgot-password');
        $this->get(route('login'))->assertSee(route('forgot-password'));

        $this->actingAs(User::factory()->create())->get(route('forgot-password'))->assertRedirect();
    }

    public function test_reset_link_is_mailed_to_existing_account(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->from(route('forgot-password'))
            ->post(route('password.email'), ['email' => strtoupper($user->email)])
            ->assertRedirect(route('forgot-password'))
            ->assertSessionHas('status');

        // The link carries the raw token; only its sha256 may be stored.
        $link = null;
        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use ($user, &$link) {
            $link = $mail->link;

            return $mail->hasTo($user->email);
        });
        $token = basename($link);
        $this->assertSame(1, PasswordResetToken::where('id_user', $user->id)
            ->where('token_hash', hash('sha256', $token))
            ->count());
    }

    public function test_unknown_email_gets_same_answer_and_no_mail(): void
    {
        Mail::fake();

        $this->from(route('forgot-password'))
            ->post(route('password.email'), ['email' => 'nobody-here@example.test'])
            ->assertRedirect(route('forgot-password'))
            ->assertSessionHas('status', 'If that e-mail has an account, we sent it a reset link :)');

        Mail::assertNothingSent();
    }

    private function tokenFor(User $user, array $attributes = []): string
    {
        PasswordResetToken::create($attributes + [
            'token_hash' => hash('sha256', 'the-token'),
            'expires_at' => now()->addHour(),
            'id_user' => $user->id,
        ]);

        return 'the-token';
    }

    public function test_valid_token_resets_password_once(): void
    {
        $user = User::factory()->create();
        $token = $this->tokenFor($user);
        $form = ['token' => $token, 'password' => 'new-password', 'password_confirmation' => 'new-password'];

        $this->get(route('password.reset', $token))
            ->assertOk()
            ->assertSee('name="token" value="'.$token.'"', false);

        $this->post(route('password.update'), $form)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password_hash));

        // The same link cannot be used twice.
        $this->post(route('password.update'), ['password' => 'other-pass', 'password_confirmation' => 'other-pass'] + $form)
            ->assertSessionHasErrors('token');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password_hash));
    }

    public function test_expired_or_fake_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = $this->tokenFor($user, ['expires_at' => now()->subMinute()]);

        foreach ([$token, 'made-up-token'] as $try) {
            $this->post(route('password.update'), ['token' => $try, 'password' => 'new-password', 'password_confirmation' => 'new-password'])
                ->assertSessionHasErrors('token');
        }

        $this->assertFalse(Hash::check('new-password', $user->fresh()->password_hash));
    }
}
