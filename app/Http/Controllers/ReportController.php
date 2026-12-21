<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    // US46: one pending report per user and auction; a resolved or dismissed one can be followed by a new report
    public function store(Request $request, Auction $auction): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $alreadyReported = $auction->reports()
            ->where('id_author', Auth::id())
            ->where('status', 'pending')
            ->exists();

        if ($alreadyReported) {
            return redirect()
                ->route('auctions.show', $auction)
                ->withErrors(['reason' => 'You have already reported this auction.']);
        }

        $auction->reports()->create([
            'reason' => $data['reason'],
            'id_author' => Auth::id(),
        ]);

        return redirect()
            ->route('auctions.show', $auction)
            ->withSuccess('Report submitted. The administrators will review it.');
    }
}
