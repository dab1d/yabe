@extends('layouts.app')

@section('title', $auction->title . ' — Auction')

@section('content')
<section class="mx-auto max-w-4xl px-4 py-10">
    <a href="{{ route('home') }}" class="text-sm">← Back to auctions</a>

    <article class="mt-6 flex flex-col gap-8 md:flex-row">
        @php($color = ['bg-amber-300', 'bg-sky-300', 'bg-pink-200'][$auction->id % 3])
        <div class="size-72 shrink-0 rounded-3xl p-4 {{ $color }}">
            @if ($image && file_exists(public_path($image)))
                <img src="{{ asset($image) }}" alt="{{ $auction->title }}" class="size-full rounded-2xl object-cover">
            @else
                <div class="flex size-full items-center justify-center rounded-2xl bg-white/40 font-serif text-8xl select-none" aria-hidden="true">
                    {{ mb_strtoupper(mb_substr($auction->title, 0, 1)) }}
                </div>
            @endif
        </div>
        <div>
        <h1 class="text-3xl">{{ $auction->title }}</h1>
        <p class="mt-4">{{ $auction->description }}</p>
        <dl class="mt-6 grid gap-2">
            <x-detail label="Starting price">{{ number_format((float) $auction->start_price, 2) }}€</x-detail>
            <x-detail label="Minimum increment">{{ number_format((float) $auction->min_increment, 2) }}€</x-detail>
            @if ($auction->reserve_price)
                <x-detail label="Reserve price">{{ number_format((float) $auction->reserve_price, 2) }}€</x-detail>
            @endif
            @if ($auction->buy_now_price)
                <x-detail label="Buy now price">{{ number_format((float) $auction->buy_now_price, 2) }}€</x-detail>
            @endif
            <x-detail label="Status">{{ ucfirst($auction->status) }}</x-detail>
            <x-detail label="Started">{{ \Carbon\Carbon::parse($auction->start_date)->toDayDateTimeString() }}</x-detail>
            <x-detail label="Ends">{{ \Carbon\Carbon::parse($auction->end_date)->toDayDateTimeString() }}</x-detail>
            <x-detail label="Time extensions">{{ $auction->extension_count }}</x-detail>
            @if ($highest = $auction->highestBid)
                <x-detail label="Current bid">{{ number_format((float) $highest->amount, 2) }}€ by {{ $highest->bidder?->name ?? 'Deleted user' }}</x-detail>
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
                <p class="mt-6"><a href="{{ route('login') }}">Log in to place a bid</a></p>
            @endguest
            @can('bid', $auction)
                <form method="POST" action="{{ route('auctions.bid', $auction) }}" class="form mt-6" data-disable-on-submit>
                    @csrf
                    <x-input name="amount" label="Your bid (€)" type="number" step="0.01" min="{{ $auction->minimumBid() }}" required />
                    <p>Minimum bid: {{ number_format($auction->minimumBid(), 2) }}€ · Your balance: {{ number_format((float) Auth::user()->authenticatedUser->credit_balance, 2) }}€</p>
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
        </div>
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
                        <span class="font-semibold">{{ number_format((float) $bid->amount, 2) }}€</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
</section>
@endsection
