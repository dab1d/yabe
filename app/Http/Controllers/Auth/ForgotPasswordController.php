<?php

namespace App\Http\Controllers\Auth;

use App\Mail\PasswordResetMail;
use Illuminate\Support\Facades\Mail;
use App\Models\PasswordResetToken;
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

    public function sendResetLink(Request $request): RedirectResponse
    {
        /*sub/change Cr7@a.pt to cr7@a.pt */
        $request->merge(['email' => User::normalizeEmail($request->email)]);
        /**  */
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
}
