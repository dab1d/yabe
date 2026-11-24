<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function show(User $user): View
    {
        $stats = DB::table('review')
            ->join('auction', 'auction.id', '=', 'review.id_auction')
            ->where('auction.id_owner', $user->id)
            ->selectRaw('AVG(review.rating) AS avg_rating, COUNT(*) AS total')
            ->first();

        $sales = Auction::where('id_owner', $user->id)
            ->where('status', 'ended')
            ->whereNotNull('id_winning_bid')
            ->latest('end_date')
            ->get();

        return view('pages.profile', [
            'user' => $user,
            'rating' => $stats->avg_rating !== null ? round((float) $stats->avg_rating, 1) : null,
            'reviewCount' => $stats->total,
            'sales' => $sales,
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

    public function myAuctions(User $user): View
    {
        return view('auctions.myAuctions', [
            'auctions' => $user->auctions()->latest('start_date')->get(),
        ]);
    }
}
