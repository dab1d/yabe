<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// US19 / US24: admins can create member or admin accounts (R503, R504)
class AdminAccountController extends Controller
{
    public function create(): View
    {
        return view('admin.users.create', [
            'permissions' => Admin::PERMISSIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => User::normalizeEmail($request->input('email')),
        ]);

        $isAdmin = $request->input('account_type') === 'admin';

        $validated = $request->validate([
            'account_type' => ['required', Rule::in(['member', 'admin'])],
            ...User::accountRules(),
            'permissions' => [
                'nullable',
                'array',
                function (string $attribute, mixed $value, \Closure $fail) use ($isAdmin): void {
                    if (! $isAdmin && ! empty($value)) {
                        $fail('Permissions can only be assigned to administrator accounts.');
                    }
                },
            ],
            'permissions.*' => ['string', Rule::in(array_keys(Admin::PERMISSIONS))],
        ]);

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password_hash' => $validated['password'],
        ];
        $permissions = $isAdmin
            ? array_values(array_unique($validated['permissions'] ?? []))
            : [];
        $user = $isAdmin
            ? User::createAdmin($attributes, $permissions)
            : User::createMember($attributes);

        if (! $user) {
            return back(fallback: route('admin.users.create'))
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
        // deleted accounts stay blocked (BR09)
        if ($user->isAnonymized()) {
            return back(fallback: route('users.show', $user))
                ->withErrors(['block' => 'Deleted accounts cannot be unblocked.']);
        }

        if (! $user->is_blocked) {
            return back(fallback: route('users.show', $user))
                ->withErrors(['block' => 'This account is not blocked.']);
        }

        // re-check in the UPDATE itself: the account may have been deleted since it was loaded
        $updated = User::query()
            ->whereKey($user->getKey())
            ->where('is_blocked', true)
            ->notAnonymized()
            ->update(['is_blocked' => false]);

        if ($updated === 0) {
            return back(fallback: route('users.show', $user))
                ->withErrors(['block' => 'This account was changed in the meantime. Please refresh the page and try again.']);
        }

        return back(fallback: route('users.show', $user))
            ->with('success', 'The account was unblocked.');
    }

    public function indexAdmins(): View
    {
        $admins = User::query()
            ->whereHas('admin')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return view('admin.admins.admins', [
            'admins' => $admins,
        ]);
    }

    // US25 / FR.041: admins view and edit another admin's permissions (R510, R511)
    public function editPermissions(Request $request, User $user): View
    {
        return view('admin.admins.permissions', [
            'target' => $user,
            'canEdit' => $request->user()->id !== $user->id,
            'permissions' => Admin::PERMISSIONS,
            'assigned' => $user->adminPermissions()->pluck('permission')->all(),
        ]);
    }

    public function updatePermissions(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(Admin::PERMISSIONS))],
        ]);

        $permissions = array_values(array_unique($validated['permissions'] ?? []));

        DB::transaction(function () use ($user, $permissions): void {
            $user->adminPermissions()->delete();

            if ($permissions !== []) {
                $user->adminPermissions()->createMany(
                    array_map(fn (string $permission) => ['permission' => $permission], $permissions)
                );
            }
        });

        return redirect()->route('admin.admins.show', $user)
            ->with('success', 'The permissions were updated.');
    }

    public function demote(User $user): RedirectResponse
    {
        DB::transaction(function () use ($user): void {
            $target = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            // race defense: the policy ran before the transaction, so a concurrent demote may have won
            abort_unless($target->isAdmin(), 404);

            // report.id_admin references admin(id_user) without ON DELETE: keep the reports, clear the reviewer
            // (product rule: id_admin becomes NULL when the admin who resolved it is demoted)
            Report::query()->where('id_admin', $target->id)->update(['id_admin' => null]);

            Admin::query()->whereKey($target->id)->delete();

            $target->authenticatedUser()->forceCreate([
                'credit_balance' => 0,
                'reserved_balance' => 0,
            ]);
        });

        return back(fallback: route('admin.admins.index'))
            ->with('success', 'The administrator was demoted to a user.');
    }
}
