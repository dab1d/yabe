@extends('layouts.app')

@section('title', $auction->title . ' — Auction')

@section('content')
<section class="mx-auto max-w-4xl px-4 py-10">
    <a href="{{ route('home') }}" class="text-sm">← Back to auctions</a>

    <article class="mt-6 flex flex-col gap-8 md:flex-row">
        <x-auction-tile :id="$auction->id" :title="$auction->title" class="size-72 shrink-0" />
        <div>
        <h1 class="text-3xl">{{ $auction->title }}</h1>
        <p class="mt-4">{{ $auction->description }}</p>
        @can('unfollow', $auction)
            <form method="POST" action="{{ route('auctions.unfollow', $auction) }}" class="mt-4">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-secondary">Unfollow auction</button>
            </form>
        @else
            @can('follow', $auction)
                <form method="POST" action="{{ route('auctions.follow', $auction) }}" class="mt-4">
                    @csrf
                    <button type="submit" class="btn">Follow auction</button>
                </form>
            @endcan
        @endcan
        <h2 class="mt-6 text-2xl">Details</h2>
        <dl class="mt-2 grid gap-2">
            <x-detail label="Starting price">{{ number_format((float) $auction->start_price, 2) }}€</x-detail>
            <x-detail label="Minimum increment">{{ number_format((float) $auction->min_increment, 2) }}€</x-detail>
            @if ($auction->reserve_price)
                <x-detail label="Reserve price">{{ number_format((float) $auction->reserve_price, 2) }}€</x-detail>
            @endif
            @if ($auction->buy_now_price)
                <x-detail label="Buy now price">{{ number_format((float) $auction->buy_now_price, 2) }}€</x-detail>
            @endif
            <x-detail label="Status">{{ ucfirst($auction->status) }}</x-detail>
            <x-detail label="Owner"><a href="{{ route('users.show', $auction->owner) }}">{{ $auction->owner->name }}</a></x-detail>
            <x-detail label="Started">{{ \Carbon\Carbon::parse($auction->start_date)->toDayDateTimeString() }}</x-detail>
            <x-detail label="Ends">{{ \Carbon\Carbon::parse($auction->end_date)->toDayDateTimeString() }}</x-detail>
            <x-detail label="Time extensions">{{ $auction->extension_count }}</x-detail>
            @if ($highest = $auction->highestBid)
                <x-detail label="Current bid">{{ number_format((float) $highest->amount, 2) }}€ by {{ $highest->bidder?->name ?? App\Models\User::DELETED_NAME }}</x-detail>
            @endif
        </dl>

        @if ($auction->item)
            <section class="mt-6">
                <h2 class="text-2xl">{{ $auction->item->name }}</h2>
                <p class="mt-2">{{ $auction->item->description }} ({{ ucfirst($auction->item->condition) }})</p>
                <div class="mt-4 flex flex-wrap gap-4">
                    @foreach ($auction->item->images as $image)
                        <img src="{{ asset($image->path) }}" alt="{{ $auction->item->name }}" class="h-40 rounded object-cover">
                    @endforeach
                </div>
            </section>
        @endif

        @if ($auction->status === 'active')
            @guest
                <p class="mt-6"><a href="{{ route('login') }}" class="btn">Log in to place a bid</a></p>
            @endguest
            @can('bid', $auction)
                <form method="POST" action="{{ route('auctions.bid', $auction) }}" class="form mt-6" data-disable-on-submit>
                    @csrf
                    <x-input name="amount" label="Your bid (€)" type="number" step="0.01" min="{{ $auction->minimumBid() }}" :hint="'Enter a bid of at least €' . number_format($auction->minimumBid(), 2) . '.'" required />
                    <p>Minimum bid: {{ number_format($auction->minimumBid(), 2) }}€ · Your balance: {{ number_format((float) Auth::user()->authenticatedUser->credit_balance, 2) }}€</p>
                    <button type="submit" class="btn">Place bid</button>
                </form>
            @endcan
        @endif

            @can('update', $auction)
                <p class="mt-4"><a href="{{ route('auctions.edit', $auction) }}" class="btn-secondary">Edit Auction</a></p>
            @endcan

            @can('delete', $auction)
                <form method="POST" action="{{ route('auctions.destroy', $auction) }}" onsubmit="return confirm('Delete this auction?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger mt-4">Delete Auction</button>
                </form>
            @endcan
        </div>
    </article>

    <section class="mt-10" id="bid-history" data-url="{{ route('auctions.bids', $auction) }}" @if ($auction->status === 'active') data-poll @endif>
        <h2 class="text-2xl">Bidding history</h2>
        <p id="bid-empty" class="mt-4" @unless ($bids->isEmpty()) hidden @endunless>No bids have been placed on this auction yet.</p>
        <ol id="bid-list" class="mt-4 space-y-3" @if ($bids->isEmpty()) hidden @endif>
            @foreach ($bids as $bid)
                <li class="flex justify-between border-b py-3">
                    <time datetime="{{ \Carbon\Carbon::parse($bid->bid_date)->toIso8601String() }}">
                        {{ \Carbon\Carbon::parse($bid->bid_date)->toDayDateTimeString() }}
                    </time>
                    <span class="font-semibold">{{ number_format((float) $bid->amount, 2) }}€</span>
                </li>
            @endforeach
        </ol>
    </section>
    @auth
        @can('report', $auction)
            {{-- open after a redirect with an error, otherwise the message stays hidden --}}
            <details class="mt-10" @if ($errors->has('reason')) open @endif>
                <summary class="cursor-pointer text-sm underline hover:text-neutral-600">Report this auction</summary>
                <form method="POST" action="{{ route('auctions.report', $auction) }}" class="form mt-4">
                    @csrf
                    <x-textarea name="reason" label="Reason for reporting" rows="4" maxlength="2000" required />
                    <button type="submit" class="btn-danger">Submit report</button>
                </form>
            </details>
        @endcan
        @can('review', $auction)
            <details class="mt-10" @if ($errors->has('rating') || $errors->has('comment')) open @endif>
                <summary class="cursor-pointer text-sm underline hover:text-neutral-600">Rate this seller</summary>
                <form method="POST" action="{{ route('auctions.reviews.store', $auction) }}" class="form mt-4">
                    @csrf
                    <x-input name="rating" label="Rating (1-5)" type="number" min="1" max="5" step="1" required />
                    <x-textarea name="comment" label="Comment (optional)" rows="4" maxlength="2000" />
                    <button type="submit" class="btn">Submit review</button>
                </form>
            </details>
        @endcan
    @endauth
</section>
@endsection
