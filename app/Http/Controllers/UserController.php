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
        $isOwner = Auth::id() === $user->id;

        return view('pages.profile', [
            'user' => $user,
            'isOwner' => $isOwner,
        ]);
    }
}
