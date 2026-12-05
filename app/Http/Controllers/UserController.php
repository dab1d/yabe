<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function show(User $user): View
    {
        $stats = $user->reviewStats();

        return view('pages.profile', [
            'user' => $user,
            'rating' => $stats['rating'],
            'reviewCount' => $stats['count'],
            'sales' => $user->auctions()->sold()->latest('end_date')->get(),
        ]);
    }

    public function edit(User $user): View
    {
        return view('pages.edit-profile', [
            'user' => $user,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->merge([
            'email' => User::normalizeEmail($request->input('email')),
        ]);

        $validated = $request->validate([
            ...User::accountRules($user),
            // This flow stores the image path; uploading an image is out of scope.
            'profile_picture' => [
                'nullable',
                'string',
                'max:2048',
                'regex:#^/?[A-Za-z0-9_-][A-Za-z0-9_.-]*(?:/[A-Za-z0-9_-][A-Za-z0-9_.-]*)*$#',
            ],
            'current_password' => [
                Rule::requiredIf(
                    $request->input('email') !== $user->email
                    || $request->filled('password')
                ),
                'nullable',
                'current_password',
            ],
        ]);

        $user->fill([
            ...Arr::only($validated, ['name', 'email', 'profile_picture']),
            ...($request->filled('password') ? ['password_hash' => $validated['password']] : []),
        ])->save();

        if ($user->wasChanged('password_hash')) {
            $request->session()->regenerate();
        }

        return redirect()
            ->route('users.edit', $user)
            ->with('success', 'Profile updated successfully.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => User::accountRules()['password'],
        ]);

        $user->update(['password_hash' => $validated['password']]);
        $request->session()->regenerate();

        return redirect()
            ->route('users.edit', $user)
            ->with('success', 'Password updated successfully.');
    }

    public function myAuctions(User $user): View
    {
        return view('auctions.myAuctions', [
            'auctions' => $user->auctions()->latest('start_date')->get(),
        ]);
    }

    public function myBids(User $user): View
    {
        return view('users.bids', [
            'bids' => $user->bids()
                ->with('auction')
                ->orderByDesc('bid_date')
                ->orderByDesc('id')
                ->get(),
        ]);
    }
}
