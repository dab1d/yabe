<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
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

        $uploadingAvatar = $request->hasFile('profile_picture');
        $validated = $request->validate([
            ...User::accountRules($user),
            'profile_picture' => $uploadingAvatar
                ? ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048']
                : [
                    'nullable',
                    'string',
                    'max:2048',
                    'regex:#^/?[A-Za-z0-9_-][A-Za-z0-9_.-]*(?:/[A-Za-z0-9_-][A-Za-z0-9_.-]*)*$#',
                ],
            'remove_profile_picture' => ['nullable', 'boolean'],
            'current_password' => [
                Rule::requiredIf(
                    $request->input('email') !== $user->email
                    || $request->filled('password')
                ),
                'nullable',
                'current_password',
            ],
        ]);

        $profilePicture = $user->profile_picture;
        $oldPicture = $profilePicture;
        $pictureChanged = false;

        if ($uploadingAvatar) {
            $profilePicture = $request->file('profile_picture')->store('avatars', 'public');
            $pictureChanged = true;
        } elseif ($request->boolean('remove_profile_picture')) {
            $profilePicture = null;
            $pictureChanged = true;
        } elseif (array_key_exists('profile_picture', $validated)) {
            $profilePicture = $validated['profile_picture'];
            $pictureChanged = $profilePicture !== $oldPicture;
        }

        $user->fill([
            ...Arr::only($validated, ['name', 'email']),
            ...($pictureChanged ? ['profile_picture' => $profilePicture] : []),
            ...($request->filled('password') ? ['password_hash' => $validated['password']] : []),
        ])->save();

        if ($pictureChanged) {
            $this->deleteStoredAvatar($user->profile_picture);
        }

        if ($user->wasChanged('password_hash')) {
            $request->session()->regenerate();
        }

        return redirect()
            ->route('users.edit', $user)
            ->with('success', 'Profile updated successfully.');
    }

    private function deleteStoredAvatar(?string $path): void
    {
        if ($path !== null && str_starts_with($path, 'avatars/')) {
            Storage::disk('public')->delete($path);
        }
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
