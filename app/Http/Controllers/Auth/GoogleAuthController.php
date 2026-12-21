<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    // US10 / US11: a known Google identity signs in; a new one becomes a member (if its e-mail is free and verified)
    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException|GuzzleException|InvalidArgumentException) {
            return $this->failedLogin();
        }

        $idValidator = Validator::make(
            ['google_id' => $googleUser->getId()],
            ['google_id' => ['required', 'string']]
        );
        if ($idValidator->fails()) {
            return $this->failedLogin();
        }

        $googleId = $idValidator->validated()['google_id'];
        $user = User::where('google_id', $googleId)->first();
        if (! $user) {
            $user = $this->createGoogleMember($googleUser, $googleId);
        }

        if (! $user || $user->is_blocked) {
            return $this->failedLogin();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))
            ->withSuccess($user->wasRecentlyCreated
                ? 'Your account was created successfully.'
                : 'You have logged in successfully!');
    }

    // Same rules as the sign-up form (unique e-mail); the account has no password, and Google must have verified the e-mail
    private function createGoogleMember(SocialiteUser $googleUser, string $googleId): ?User
    {
        $attributes = [
            'name' => $googleUser->getName(),
            'email' => User::normalizeEmail($googleUser->getEmail()),
            'password' => null,
            'google_id' => $googleId,
            'email_verified' => $googleUser->getRaw()['email_verified'] ?? false,
        ];
        $rules = array_merge(User::accountRules(), [
            'password' => ['nullable'],
            'google_id' => ['required', 'string'],
            'email_verified' => ['accepted'],
        ]);

        $validator = Validator::make($attributes, $rules);
        if ($validator->fails()) {
            return null;
        }

        $validated = $validator->validated();

        return User::createMember([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'google_id' => $validated['google_id'],
        ]);
    }

    private function failedLogin(): RedirectResponse
    {
        return redirect()->route('login')
            ->withErrors([
                'email' => 'Google sign-in failed. If you already have an account with this email, sign in with your password.',
            ]);
    }
}
