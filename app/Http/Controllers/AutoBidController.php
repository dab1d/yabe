<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Services\AutoBidService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AutoBidController extends Controller
{
    // R304 / US47: the auto_bid triggers check BR01 and BR07, then the auto-bid bids right away if it can lead
    public function update(Request $request, Auction $auction, AutoBidService $autoBids): RedirectResponse
    {
        abort_unless($auction->isPublic(), 404);

        $data = $request->validate([
            'max_amount' => ['required', 'numeric', 'decimal:0,2', 'min:'.round($auction->minimumBid(), 2), 'max:9999999999.99'],
        ]);

        $show = redirect()->route('auctions.show', $auction);

        if (! Auction::active()->whereKey($auction->id)->exists()) {
            return $show->withErrors(['max_amount' => 'Auto-bids can only be set on active auctions that have not ended.']);
        }

        try {
            // shortcut: auto_bid has no UNIQUE (id_user, id_auction), so two requests at the same instant can both insert; add it to the EBD to close this
            $auction->autoBids()->updateOrCreate(
                ['id_user' => Auth::id()],
                ['max_amount' => $data['max_amount'], 'is_active' => true],
            );
        } catch (QueryException $e) {
            $error = $this->ruleViolation($e);
            if ($error === null) {
                throw $e;
            }

            return $show->withErrors(['max_amount' => $error]);
        }

        $autoBids->resolve($auction);

        return $show->withSuccess('Your auto-bid was saved!');
    }

    // R305 / US47: bids already placed stay; an auto-bid never holds credit, so there is nothing to release
    public function destroy(Auction $auction): RedirectResponse
    {
        abort_if($auction->autoBids()->where('id_user', Auth::id())->delete() === 0, 404);

        return redirect()->route('auctions.show', $auction)->withSuccess('Your auto-bid was removed.');
    }
}
