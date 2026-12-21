<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// US19 / US24: admins can create member or admin accounts (R503, R504)
class AdminAccountController extends Controller
{
    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => User::normalizeEmail($request->input('email')),
        ]);

        $validated = $request->validate([
            'account_type' => ['required', Rule::in(['member', 'admin'])],
            ...User::accountRules(),
        ]);

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password_hash' => $validated['password'],
        ];
        $user = $validated['account_type'] === 'admin'
            ? User::createAdmin($attributes)
            : User::createMember($attributes);

        if (! $user) {
            return back()
                ->withErrors(['email' => 'An account with this email already exists.'])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        // unlike sign-up, the admin stays logged in as themselves
        return redirect()->route('admin.index')
            ->with('success', $validated['account_type'] === 'admin'
                ? 'The administrator account was created.'
                : 'The user account was created.');
    }

    public function block(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back(fallback: route('users.show', $user))
                ->withErrors(['block' => 'You cannot block your own account.']);
        }

        if ($user->is_blocked) {
            return back(fallback: route('users.show', $user))
                ->withErrors(['block' => 'This account is already blocked.']);
        }

        $user->update(['is_blocked' => true]);

        return back(fallback: route('users.show', $user))
            ->with('success', 'The account was blocked.');
    }

    // US22 / FR.043: inverse of block (R508)
    public function unblock(User $user): RedirectResponse
    {
        // deleted accounts stay blockeda (BR09)
        if ($user->isAnonymized()) {
            return redirect()->route('users.show', $user)
                ->withErrors(['block' => 'Deleted accounts cannot be unblocked.']);
        }

        if (! $user->is_blocked) {
            return redirect()->route('users.show', $user)
                ->withErrors(['block' => 'This account is not blocked.']);
        }

        // re-check in the UPDATE itself: the account may have been deleted since it was loaded
        $updated = User::query()
            ->whereKey($user->getKey())
            ->where('is_blocked', true)
            ->notAnonymized()
            ->update(['is_blocked' => false]);

        if ($updated === 0) {
            return redirect()->route('users.show', $user)
                ->withErrors(['block' => 'This account was changed in the meantime. Please refresh the page and try again.']);
        }

        return redirect()->route('users.show', $user)
            ->with('success', 'The account was unblocked.');
    }

}
