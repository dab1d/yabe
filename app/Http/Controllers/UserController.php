<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display the profile of a specific user (US08).
     */
    public function show(int $id): View
    {
        $user = User::findOrFail($id);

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
