<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function store(Request $request, Auction $auction): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            DB::transaction(function () use ($auction, $data): void {
                DB::table('review')->insert([
                    'id_author' => Auth::id(),
                    'id_auction' => $auction->id,
                    'rating' => $data['rating'],
                    'comment' => $data['comment'] ?? '',
                ]);
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() === '23505') {
                $message = 'You have already reviewed this auction.';
            } elseif ($exception->getCode() === '23503') {
                $message = 'Only registered bidders can review an auction.';
            } else {
                $message = $this->ruleViolation($exception);
                if ($message === null) {
                    throw $exception;
                }
            }

            return redirect()
                ->route('auctions.show', $auction)
                ->withErrors(['rating' => $message])
                ->withInput();
        }

        return redirect()
            ->route('auctions.show', $auction)
            ->withSuccess('Your review was submitted.');
    }
}
