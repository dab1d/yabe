<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

// US17 / FR.042: admins search accounts by name or e-mail (R501).
class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';
        $q = $q === '' ? null : mb_substr($q, 0, 250);

        $users = User::query()
            ->notAnonymized()
            ->withExists(['authenticatedUser', 'admin'])
            ->when($q !== null, fn ($query) => $this->search($query, $q))
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return view('admin.users.index', [
            'users' => $users,
            'q' => $q,
        ]);
    }

    // US18 / FR.042: read-only account details (R502)
    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user->load(['admin', 'authenticatedUser'])->loadCount(['auctions', 'bids', 'reports']),
            'reviews' => $user->reviewStats(),
            'auctions' => $user->auctions()->latest('start_date')->latest('id')->limit(5)->get(),
            'bids' => $user->bids()->with('auction')->latest('bid_date')->latest('id')->limit(5)->get(),
        ]);
    }

    // US20 / FR.042: admins correct a member's name and e-mail (R505); the password stays with its owner (US12)
    public function edit(User $user): View
    {
        return view('admin.users.edit', ['user' => $user]);
    }

    // R506: same rules as the profile form, without the current password the owner would need
    public function update(Request $request, User $user): RedirectResponse
    {
        $request->merge(['email' => User::normalizeEmail($request->input('email'))]);

        $validated = $request->validate(Arr::except(User::accountRules($user), ['password']));

        $user->fill($validated)->save();

        return redirect()->route('admin.users.show', $user)->with('success', 'The account was updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $query = $request->input('q');
        $queryParameters = is_string($query) && $query !== '' ? ['q' => $query] : [];
        $indexUrl = route('admin.users.index', $queryParameters);

        if ($user->hasActiveAuctions()) {
            return redirect($indexUrl)->withErrors([
                'delete_account' => 'This account cannot be deleted while it owns active auctions.',
            ]);
        }

        if ($user->isLeadingActiveAuction()) {
            return redirect($indexUrl)->withErrors([
                'delete_account' => 'This account cannot be deleted while its user is the highest bidder in an active auction.',
            ]);
        }

        if (! $user->anonymize()) {
            return redirect($indexUrl)->withErrors([
                'delete_account' => 'This account changed while it was being deleted. Refresh the list and try again.',
            ]);
        }

        return redirect($indexUrl)->with('success', 'The user account was deleted.');
    }

    private function search(Builder $query, string $q): void
    {
        $pattern = '%'.addcslashes($q, '\\%_').'%';

        $query->where(function ($query) use ($pattern): void {
            $query->whereLike('name', $pattern)
                ->orWhereLike('email', $pattern);
        });
    }
}
