<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserController extends Controller
{
    // Show a user's profile (US08)
    public function show(User $user): View
    {
        $isOwner = Auth::check() && Auth::id() === $user->id;

        if ($isOwner) {
            $user->load('authenticatedUser');
        }

        return view('pages.profile', [
            'user' => $user,
            'isOwner' => $isOwner,
        ]);
    }
}
