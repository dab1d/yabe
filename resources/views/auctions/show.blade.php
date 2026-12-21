@extends('layouts.app')

@section('title', $auction->title . ' — Auction')
@section('og_image', $auction->coverImageUrl() ?? asset('images/og-default.png'))

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10">
    {{-- Breadcrumb and quick actions --}}
    <nav aria-label="Auction navigation" class="flex flex-wrap items-center justify-between gap-2 text-sm">
        <p class="flex flex-wrap items-center gap-2">
            <a href="{{ route('home') }}" class="underline hover:text-neutral-600">Home</a>
            @if ($auction->item?->category)
                <span aria-hidden="true">›</span>
                <a href="{{ route('home', ['category' => $auction->item->category->id]) }}" class="underline hover:text-neutral-600">{{ $auction->item->category->name }}</a>
            @endif
            <span aria-hidden="true">›</span>
            <span>{{ $auction->item?->name ?? $auction->title }}</span>
        </p>
        <p class="flex flex-wrap items-center gap-4">
            @can('update', $auction)
                <a href="{{ route('auctions.edit', $auction) }}" class="underline hover:text-neutral-600">Edit</a>
            @endcan
            @auth
                @can('report', $auction)
                    <a href="#report" class="underline hover:text-neutral-600">Report</a>
                @endcan
            @endauth
            <a href="{{ route('home', ['q' => $auction->title]) }}" class="underline hover:text-neutral-600">Search</a>
        </p>
    </nav>

    <article class="mt-6 grid gap-6 sm:grid-cols-2">
        {{-- Cover --}}
        <div class="flex flex-col gap-3">
            <x-auction-tile :id="$auction->id" :title="$auction->title" :image="$auction->coverImageUrl()" class="size-72 w-full" />

            @if ($auction->item?->images->count() > 1)
                <div class="flex flex-wrap gap-2">
                    @foreach ($auction->item->images->skip(1) as $image)
                        <img src="{{ $image->url() }}" alt="{{ $auction->item->name }}" class="size-32 rounded object-cover">
                    @endforeach
                </div>
            @endif

            @can('unfollow', $auction)
                <form method="POST" action="{{ route('auctions.unfollow', $auction) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-secondary w-full">Unfollow auction</button>
                </form>
            @else
                @can('follow', $auction)
                    <form method="POST" action="{{ route('auctions.follow', $auction) }}">
                        @csrf
                        <button type="submit" class="btn w-full">Follow auction</button>
                    </form>
                @endcan
            @endcan
        </div>

        {{-- Item information --}}
        <div class="rounded-lg border border-neutral-200 p-6">
            <h1 class="text-2xl">{{ $auction->title }}</h1>

            <h2 class="mt-6 text-lg font-semibold">Item Information</h2>
            <dl class="mt-2 space-y-3">
                @if ($highest = $auction->highestBid)
                    <x-detail label="Current bid">{{ number_format((float) $highest->amount, 2) }}€ by {{ $highest->bidder?->name ?? App\Models\User::DELETED_NAME }}</x-detail>
                @else
                    <x-detail label="Current bid">{{ number_format((float) $auction->start_price, 2) }}€ (no bids yet)</x-detail>
                @endif
                <x-detail label="Bids">{{ $bids->count() }}</x-detail>
                <x-detail label="Seller">
                    <a href="{{ route('users.show', $auction->owner) }}" class="underline hover:text-neutral-600">{{ $auction->owner->name }}</a>
                    @if ($sellerRating !== null)
                        ({{ $sellerRating }} ★)
                    @endif
                </x-detail>
                <x-detail label="Time left">{{ $auction->timeLeftLabel() }}</x-detail>
                <x-detail label="Status">{{ ucfirst($auction->status) }}</x-detail>
            </dl>

            @if ($auction->status === 'active')
                @guest
                    <p class="mt-6"><a href="{{ route('login') }}" class="btn">Log in to place a bid</a></p>
                @endguest
                @can('bid', $auction)
                    <form method="POST" action="{{ route('auctions.bid', $auction) }}" class="form mt-6" data-disable-on-submit>
                        @csrf
                        <x-input name="amount" label="Your bid (€)" type="number" step="0.01" min="{{ $auction->minimumBid() }}" :placeholder="'e.g. ' . number_format($auction->minimumBid(), 2)" :hint="'Enter a bid of at least €' . number_format($auction->minimumBid(), 2) . '.'" required
                            help="Your bid must be at least the minimum bid and cannot exceed your credit balance. You cannot outbid yourself." />
                        <p>Minimum bid: {{ number_format($auction->minimumBid(), 2) }}€ · Your balance: {{ number_format((float) Auth::user()->authenticatedUser->credit_balance, 2) }}€</p>
                        <button type="submit" class="btn">Place bid</button>
                    </form>
                    <form method="POST" action="{{ route('auctions.auto-bid.update', $auction) }}" class="form mt-6" data-disable-on-submit>
                        @csrf
                        @method('PUT')
                        <x-input name="max_amount" label="Auto-bid maximum (€)" type="number" step="0.01" min="{{ $auction->minimumBid() }}" :value="$autoBid?->max_amount" :placeholder="'e.g. ' . number_format($auction->minimumBid(), 2)" hint="We bid for you, only what is needed to lead, and never above this amount." required />
                        @if ($autoBid?->is_active)
                            <p>Your max: {{ number_format((float) $autoBid->max_amount, 2) }}€</p>
                        @elseif ($autoBid)
                            @if ($auction->buy_now_price !== null && $auction->minimumBid() >= (float) $auction->buy_now_price)
                                <p>Your auto-bid stopped because the next bid would reach the Buy Now price. Use Buy Now to purchase the item.</p>
                            @else
                                <p>Your auto-bid of {{ number_format((float) $autoBid->max_amount, 2) }}€ was outbid. Set a higher maximum to keep bidding.</p>
                            @endif
                        @endif
                        <button type="submit" class="btn-secondary">{{ $autoBid ? 'Update auto-bid' : 'Set auto-bid' }}</button>
                    </form>
                    @if ($autoBid)
                        <form method="POST" action="{{ route('auctions.auto-bid.destroy', $auction) }}" class="mt-2">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger">Remove auto-bid</button>
                        </form>
                    @endif
                    @if ($auction->buy_now_price !== null)
                        <form method="POST" action="{{ route('auctions.buyNow', $auction) }}" class="mt-4" data-disable-on-submit>
                            @csrf
                            <button type="submit" class="btn-secondary w-full">
                                Buy now for {{ number_format((float) $auction->buy_now_price, 2) }}€
                            </button>
                            @error('buy_now')
                                <span class="error" role="alert">{{ $message }}</span>
                            @enderror
                        </form>
                    @endif
                @endcan
            @endif
        </div>
    </article>

    <div class="mt-6 grid gap-6 sm:grid-cols-2">
        {{-- Description --}}
        <section class="rounded-lg border border-neutral-200 p-6">
            <h2 class="text-lg font-semibold">Description</h2>
            <p class="mt-2">{{ $auction->description }}</p>

            @if ($auction->item)
                <h3 class="mt-6 text-lg font-semibold">{{ $auction->item->name }}</h3>
                <p class="mt-2">{{ $auction->item->description }} ({{ ucfirst($auction->item->condition) }})</p>
            @endif

            <h3 class="mt-6 text-lg font-semibold">Details</h3>
            <dl class="mt-2 space-y-3">
                <x-detail label="Starting price">{{ number_format((float) $auction->start_price, 2) }}€</x-detail>
                <x-detail label="Minimum increment">{{ number_format((float) $auction->min_increment, 2) }}€</x-detail>
                @if ($auction->reserve_price)
                    <x-detail label="Reserve price">{{ number_format((float) $auction->reserve_price, 2) }}€</x-detail>
                @endif
                @if ($auction->buy_now_price)
                    <x-detail label="Buy now price">{{ number_format((float) $auction->buy_now_price, 2) }}€</x-detail>
                @endif
                @if ($auction->item?->category)
                    <x-detail label="Category">{{ $auction->item->category->name }}</x-detail>
                @endif
                <x-detail label="Started">{{ $auction->start_date->toDayDateTimeString() }}</x-detail>
                <x-detail label="Ends">{{ $auction->end_date->toDayDateTimeString() }}</x-detail>
                <x-detail label="Time extensions">{{ $auction->extension_count }}</x-detail>
            </dl>
        </section>

        {{-- Bidding history --}}
        <section class="rounded-lg border border-neutral-200 p-6" id="bid-history" data-url="{{ route('auctions.bids', $auction) }}" @if ($auction->status === 'active') data-auction-id="{{ $auction->id }}" @endif>
            <h2 class="text-lg font-semibold">Bidding history</h2>

            <div class="mt-2 flex justify-between gap-2 text-sm font-semibold">
                <span>Bidder</span>
                <span>Amount (€)</span>
                <span>Date &amp; Time</span>
            </div>

            <p id="bid-empty" class="mt-4" @unless ($bids->isEmpty()) hidden @endunless>No bids have been placed on this auction yet.</p>
            <ol id="bid-list" class="mt-2" @if ($bids->isEmpty()) hidden @endif>
                @foreach ($bids as $bid)
                    <li class="flex justify-between gap-2 border-b py-3 text-sm">
                        <span class="font-medium">{{ $bid->bidder?->name ?? App\Models\User::DELETED_NAME }}</span>
                        <span class="font-semibold">{{ number_format((float) $bid->amount, 2) }}€</span>
                        <time datetime="{{ $bid->bid_date->toIso8601String() }}">
                            {{ $bid->bid_date->toDayDateTimeString() }}
                        </time>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>

    @canany(['update', 'delete'], $auction)
        <div class="mt-6 flex flex-wrap items-center gap-4">
            @can('update', $auction)
                <a href="{{ route('auctions.edit', $auction) }}" class="btn-secondary">Edit Auction</a>
            @endcan

            @can('delete', $auction)
                <form method="POST" action="{{ route('auctions.destroy', $auction) }}" onsubmit="return confirm('Delete this auction?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger">Delete Auction</button>
                </form>
            @endcan
        </div>
    @endcanany

    @auth
        @can('report', $auction)
            {{-- open after a redirect with an error, otherwise the message stays hidden --}}
            <details class="mt-10" id="report" @if ($errors->has('reason')) open @endif>
                <summary class="cursor-pointer text-sm underline hover:text-neutral-600">Report this auction</summary>
                <form method="POST" action="{{ route('auctions.report', $auction) }}" class="form mt-4">
                    @csrf
                    <x-textarea name="reason" label="Reason for reporting" rows="4" maxlength="2000" placeholder="Explain why this auction should be reviewed" required
                        help="Explain what is wrong with this auction, for example a prohibited item or misleading description. Reports are reviewed by moderators." />
                    <button type="submit" class="btn-danger">Submit report</button>
                </form>
            </details>
        @endcan
        @can('review', $auction)
            <details class="mt-10" @if ($errors->has('rating') || $errors->has('comment')) open @endif>
                <summary class="cursor-pointer text-sm underline hover:text-neutral-600">Rate this seller</summary>
                <form method="POST" action="{{ route('auctions.reviews.store', $auction) }}" class="form mt-4">
                    @csrf
                    <x-input name="rating" label="Rating (1-5)" type="number" min="1" max="5" step="1" placeholder="1 to 5" required
                        help="Choose a whole number from 1 (worst) to 5 (best) to rate this seller." />
                    <x-textarea name="comment" label="Comment (optional)" rows="4" maxlength="2000" placeholder="Share your feedback"
                        help="Optional feedback for the seller. It will be shown on their profile." />
                    <button type="submit" class="btn">Submit review</button>
                </form>
            </details>
        @endcan
    @endauth
</div>
@endsection
