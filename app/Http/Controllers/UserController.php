<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class UserController extends Controller
{
    public function show(User $user): View
    {
        $stats = $user->reviewStats();
        $notifications = Auth::user()?->can('update', $user) && ! $user->is_blocked
            ? $user->notifications()
                ->notSnoozed()
                ->latestFirst()
                ->withAuctionRelations()
                ->limit(Notification::PROFILE_PREVIEW_LIMIT)
                ->get()
            : null;

        return view('pages.profile', [
            'user' => $user,
            'rating' => $stats['rating'],
            'reviewCount' => $stats['count'],
            'sales' => $user->auctions()->sold()->latest('end_date')->get(),
            'notifications' => $notifications,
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
            ...Arr::except(User::accountRules($user), ['password']),
            'current_password' => [
                Rule::requiredIf($user->password_hash !== null && $request->input('email') !== $user->email),
                'nullable',
                'current_password',
            ],
        ]);

        $user->fill(Arr::only($validated, ['name', 'email']))->save();

        return redirect()
            ->route('users.edit', $user)
            ->with('success', 'Profile updated successfully.');
    }

    public function storeProfilePicture(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'profile_picture' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $path = $validated['profile_picture']->store($user->avatarDirectory(), 'public');
        if ($path === false) {
            return back(fallback: route('users.edit', $user))->withErrors(['profile_picture' => 'The profile picture could not be saved.']);
        }

        try {
            $user->replaceProfilePicture($path);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);

            throw $exception;
        }

        return redirect()->route('users.show', $user)->with('success', 'Profile picture updated.');
    }

    public function updatePassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => $user->password_hash !== null ? ['required', 'current_password'] : ['nullable'],
            'password' => User::accountRules()['password'],
        ]);

        $user->update(['password_hash' => $validated['password']]);
        // AuthenticateSession stores the logged-in user's hash after the request: give it the updated model
        Auth::setUser($user);
        $request->session()->regenerate();

        return redirect()
            ->route('users.edit', $user)
            ->with('success', 'Password updated successfully.');
    }

    // R115 / US04: anonymizes the account (TRAN02) and signs the user out.
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'delete_password' => $user->password_hash !== null ? ['required', 'current_password'] : ['nullable'],
        ]);

        if ($user->hasActiveAuctions()) {
            return back(fallback: route('users.edit', $user))->withErrors([
                'delete_account' => 'You cannot delete your account while you own active auctions.',
            ]);
        }

        if ($user->isLeadingActiveAuction()) {
            return back(fallback: route('users.edit', $user))->withErrors([
                'delete_account' => 'You cannot delete your account while you are the highest bidder in an active auction.',
            ]);
        }

        if (! $user->anonymize()) {
            return back(fallback: route('users.edit', $user))->withErrors([
                'delete_account' => 'Your account changed while it was being deleted. Refresh the page and try again.',
            ]);
        }

        // same steps as LogoutController
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Your account was deleted.');
    }

    public function myAuctions(User $user): View
    {
        return view('auctions.list', [
            'auctions' => $user->auctions()->with(['highestBid', 'item.images'])->latest('start_date')->get(),
            'title' => 'My auctions',
            'empty' => 'You have not created any auctions yet.',
        ]);
    }

    public function followedAuctions(User $user): View
    {
        return view('auctions.list', [
            'auctions' => $user->followedAuctions()
                ->with(['highestBid', 'item.images'])
                ->public()
                ->orderBy('auction.end_date')
                ->orderBy('auction.id')
                ->get(),
            'title' => 'Followed auctions',
            'empty' => 'You are not following any auctions yet.',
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

    public function credit(User $user): View
    {
        return view('users.credit', ['user' => $user]);
    }

    public function deposit(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['bail', 'required', 'numeric', 'decimal:0,2', 'between:0.01,9999999999.99'],
        ]);

        try {
            $user->authenticatedUser()->firstOrFail()->deposit((string) $validated['amount']);
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '22003') {
                throw $exception;
            }

            return back(fallback: route('users.credit', $user))->withInput()->withErrors([
                'amount' => 'This deposit would exceed the maximum account balance.',
            ]);
        }

        return redirect()->route('users.credit', $user)->with('success', 'Credit added successfully.');
    }
}
