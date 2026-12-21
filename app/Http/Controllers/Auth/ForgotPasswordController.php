<?php

namespace App\Http\Controllers\Auth;

use App\Mail\PasswordResetMail;
use Illuminate\Support\Facades\Mail;
use App\Models\PasswordResetToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function showForgotPasswordForm(): View
    {
        return view('auth.forgot-password');
    }

    // US12: only the token's hash is stored, and the answer is the same whether or not the e-mail has an account
    public function sendResetLink(Request $request): RedirectResponse
    {
        // e-mails are stored in lower case (Cr7@a.pt -> cr7@a.pt)
        $request->merge(['email' => User::normalizeEmail($request->email)]);
        $data = $request->validate(['email' => 'required|email']);

        $user = User::where('email', $data['email'])->first();

        if($user){
            $token = Str::random(64);

            PasswordResetToken::create([
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(60),
                'id_user' => $user->id
            ]);
            Mail::to($user->email)->send(new PasswordResetMail(route('password.reset', $token)));

        }
        return back()->with('status','If that e-mail has an account, we sent it a reset link :)');
    }

    public function showResetForm(string $token): View
    {
        return view('auth.reset-password', ['token' => $token]);
    }

    // The token row is locked, so two requests with the same link cannot both reset the password
    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'password' => User::accountRules()['password'],
        ]);

        return DB::transaction(function () use ($data) {
            $reset = PasswordResetToken::where('token_hash', hash('sha256', $data['token']))
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if ($reset) {
                $reset->user->update(['password_hash' => $data['password']]);
                $reset->update(['used_at' => now()]);
            }
            else {
                return back()->withErrors(['token' => 'This reset link is invalid or has expired.']);
            }
            return redirect()->route('login')->with('status', 'Your password was reset. You can log in now.');
        });
    }

}
