@extends('layouts.app')

@section('title', $auction->title . ' — Auction')

@section('content')
<section class="mx-auto max-w-4xl px-4 py-10">
    <a href="{{ route('home') }}" class="text-sm">← Back to auctions</a>

    <article class="mt-6">
        <h1 class="text-3xl">{{ $auction->title }}</h1>
        <p class="mt-4">{{ $auction->description }}</p>
        <dl class="mt-6 grid gap-2">
            <div>
                <dt class="inline font-semibold">Starting price:</dt>
                <dd class="inline">{{ number_format((float) $auction->start_price, 2) }}€</dd>
            </div>
            <div>
                <dt class="inline font-semibold">Minimum increment:</dt>
                <dd class="inline">{{ number_format((float) $auction->min_increment, 2) }}€</dd>
            </div>
            @if ($auction->reserve_price)
                <div>
                    <dt class="inline font-semibold">Reserve price:</dt>
                    <dd class="inline">{{ number_format((float) $auction->reserve_price, 2) }}€</dd>
                </div>
            @endif
            @if ($auction->buy_now_price)
                <div>
                    <dt class="inline font-semibold">Buy now price:</dt>
                    <dd class="inline">{{ number_format((float) $auction->buy_now_price, 2) }}€</dd>
                </div>
            @endif
            <div>
                <dt class="inline font-semibold">Status:</dt>
                <dd class="inline">{{ ucfirst($auction->status) }}</dd>
            </div>
            <div>
                <dt class="inline font-semibold">Started:</dt>
                <dd class="inline">{{ \Carbon\Carbon::parse($auction->start_date)->toDayDateTimeString() }}</dd>
            </div>
            <div>
                <dt class="inline font-semibold">Ends:</dt>
                <dd class="inline">{{ \Carbon\Carbon::parse($auction->end_date)->toDayDateTimeString() }}</dd>
            </div>
            <div>
                <dt class="inline font-semibold">Time extensions:</dt>
                <dd class="inline">{{ $auction->extension_count }}</dd>
            </div>
            @if ($bids->isNotEmpty())
                <div>
                    <dt class="inline font-semibold">Current bid:</dt>
                    <dd class="inline">{{ number_format((float) $bids->first()->amount, 2) }}€ by {{ $bids->first()->bidder ?? 'Deleted user' }}</dd>
                </div>
            @endif
        </dl>

        @if ($auction->item)
            <section class="mt-6">
                <h2 class="text-2xl">{{ $auction->item->name }}</h2>
                <p class="mt-2">{{ $auction->item->description }} ({{ ucfirst($auction->item->condition) }})</p>
                <div class="mt-4 flex flex-wrap gap-4">
                    @foreach ($images as $path)
                        <img src="{{ asset($path) }}" alt="{{ $auction->item->name }}" class="h-40 rounded object-cover">
                    @endforeach
                </div>
            </section>
        @endif

        @if ($auction->status === 'active')
            @guest
                <p class="mt-6"><a href="{{ route('login') }}">Log in to place a bid</a></p>
            @endguest
            @can('bid', $auction)
                <form method="POST" action="{{ route('auctions.bid', $auction) }}" class="form mt-6" data-disable-on-submit>
                    @csrf
                    <x-input name="amount" label="Your bid (€)" type="number" step="0.01" min="{{ $minBid }}" required />
                    <p>Minimum bid: {{ number_format($minBid, 2) }}€ · Your balance: {{ number_format((float) $balance, 2) }}€</p>
                    <button type="submit" class="btn">Place bid</button>
                </form>
            @endcan
        @endif
        @can('delete-auction', $auction)
            <form method="POST" action="{{ route('auctions.destroy', $auction) }}" onsubmit="return confirm('Delete this auction?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn mt-4">Delete Auction</button>
            </form>
        @endcan
    </article>

    <section class="mt-10">
        <h2 class="text-2xl">Bidding history</h2>
        @if ($bids->isEmpty())
            <p class="mt-4">No bids have been placed on this auction yet.</p>
        @else
            <ol class="mt-4 space-y-3">
                @foreach ($bids as $bid)
                    <li class="flex justify-between border-b py-3">
                        <time datetime="{{ \Carbon\Carbon::parse($bid->bid_date)->toIso8601String() }}">
                            {{ \Carbon\Carbon::parse($bid->bid_date)->toDayDateTimeString() }}
                        </time>
                        <span>{{ $bid->bidder ?? 'Deleted user' }}</span>
                        <span class="font-semibold">{{ number_format((float) $bid->amount, 2) }}€</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
</section>
@endsection
