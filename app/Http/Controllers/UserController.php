<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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
            'email' => User::normalizeEmail($request->input('email')),
        ]);

        $validated = $request->validate([
            ...User::accountRules(passwordRequired: false, exceptUserId: $user->id),
            // This flow stores the image path; uploading an image is out of scope.
            'profile_picture' => ['nullable', 'string', 'max:2048'],
            'current_password' => [
                Rule::requiredIf(
                    $request->input('email') !== $user->email
                    || $request->filled('password')
                ),
                'nullable',
                'current_password',
            ],
        ]);

        $user->fill(Arr::only($validated, ['name', 'email', 'profile_picture']));

        $passwordChanged = $request->filled('password');
        if ($passwordChanged) {
            $user->password_hash = $validated['password'];
        }

        $user->save();

        if ($passwordChanged) {
            $request->session()->regenerate();
        }

        return redirect()
            ->route('users.edit', $user)
            ->with('success', 'Profile updated successfully.');
    }
}
