<?php
 
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{

    /**
     * Show the login form. Signed-in users never get here (guest middleware).
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Process an authentication attempt.
     *
     * Validates the incoming request, checks the provided
     * credentials, and logs the user in if successful.
     * The session is regenerated to protect against session fixation.
     */
    public function authenticate(Request $request): RedirectResponse
    {
        // Emails are stored in lowercase on sign-up, so compare them the same way.
        $request->merge(['email' => strtolower((string) $request->input('email'))]);

        // Validate the request data.
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);
 
        // Attempt to authenticate and log in the user. Blocked users cannot sign in.
        if (Auth::attempt([...$credentials, 'is_blocked' => false])) {
            // Regenerate the session ID to prevent session fixation attacks.
            $request->session()->regenerate();
 
            // Redirect the user to their intended destination (default: home).
            return redirect()->intended(route('home'))
                ->withSuccess('You have logged in successfully!');
        }
 
        // Authentication failed: return back with an error message.
        return back(fallback: route('login'))->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }
}
