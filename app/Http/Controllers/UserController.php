<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('pages.edit-profile', [
            'user' => $user,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $request->merge([
            'email' => strtolower((string) $request->input('email')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:250'],
            'email' => [
                'required',
                'string',
                'email',
                'max:250',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'profile_picture' => ['nullable', 'string', 'max:2048'],
            'password' => ['nullable', 'string', 'min:4', 'confirmed'],
            'current_password' => [
                Rule::requiredIf(
                    ($request->filled('email') && $request->input('email') !== $user->email)
                    || $request->filled('password')
                ),
                'current_password',
            ],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (array_key_exists('profile_picture', $validated)) {
            $user->profile_picture = $validated['profile_picture'];
        }

        if (! empty($validated['password'])) {
            $user->password_hash = $validated['password'];
        }

        $user->save();

        return redirect()
            ->route('users.edit', $user)
            ->with('success', 'Profile updated successfully.');
    }
}
