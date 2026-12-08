<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $exception) {
            report($exception);

            return redirect()->route('login')
                ->with('error', 'Your Google login session expired. Please try again.');
        } catch (GuzzleException|InvalidArgumentException $exception) {
            report($exception);

            return redirect()->route('login')
                ->with('error', 'Unable to sign in with Google. Please try again.');
        }

        if (! $googleUser instanceof GoogleUser) {
            return $this->failedLogin();
        }

        $googleId = $googleUser->getId();
        if ((! is_string($googleId) && ! is_int($googleId)) || (string) $googleId === '') {
            return $this->failedLogin();
        }
        $googleId = (string) $googleId;

        $user = User::where('google_id', $googleId)->first();

        if (! $user) {
            $email = User::normalizeEmail($googleUser->getEmail());
            $name = $googleUser->getName();
            $emailVerified = filter_var(
                $googleUser->getRaw()['email_verified'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );

            if (! is_string($email)
                || ! filter_var($email, FILTER_VALIDATE_EMAIL)
                || ! is_string($name)
                || trim($name) === ''
                || ! $emailVerified) {
                return $this->failedLogin();
            }

            try {
                $user = DB::transaction(function () use ($googleId, $email, $name): User {
                    $user = User::where('google_id', $googleId)->lockForUpdate()->first()
                        ?? User::where('email', $email)->lockForUpdate()->first();

                    if ($user) {
                        if ($user->is_blocked) {
                            return $user;
                        }

                        if (! $user->google_id) {
                            $user->update(['google_id' => $googleId]);
                        }

                        return $user;
                    }

                    $user = User::create([
                        'name' => trim($name),
                        'email' => $email,
                        'google_id' => $googleId,
                    ]);
                    $user->authenticatedUser()->create();

                    return $user;
                });
            } catch (QueryException $exception) {
                if ($exception->getCode() !== '23505') {
                    throw $exception;
                }

                $user = User::where('google_id', $googleId)->first();
                if (! $user) {
                    return $this->failedLogin();
                }
            }
        }

        if ($user->is_blocked) {
            return $this->failedLogin();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))
            ->withSuccess('You have logged in successfully!');
    }

    private function failedLogin(): RedirectResponse
    {
        return redirect()->route('login')
            ->with('error', 'Google sign-in failed. Please try again or sign in with your email and password.');
    }
}
