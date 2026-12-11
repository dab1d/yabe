<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// US24 (FR.041): an admin creates another admin account (R503, R504)
class AdminAccountController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()
                ->whereHas('authenticatedUser')
                ->notAnonymized()
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => User::normalizeEmail($request->input('email')),
        ]);

        $validated = $request->validate(User::accountRules());

        $user = User::createAdmin([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password_hash' => $validated['password'],
        ]);

        if (! $user) {
            return back()
                ->withErrors(['email' => 'An account with this email already exists.'])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        // unlike sign-up, the admin stays logged in as themselves
        return redirect()->route('admin.index')
            ->with('success', 'The administrator account was created.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if (! $user->anonymize()) {
            return redirect()->route('admin.users.index')->withErrors([
                'delete_account' => 'This account cannot be deleted while it has active auctions or is the highest bidder on one.',
            ]);
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'The user account was deleted.');
    }
}
