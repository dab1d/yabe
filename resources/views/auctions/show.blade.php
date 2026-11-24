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
                <dt class="inline font-semibold">Status:</dt>
                <dd class="inline">{{ ucfirst($auction->status) }}</dd>
            </div>
            <div>
                <dt class="inline font-semibold">Ends:</dt>
                <dd class="inline">{{ \Carbon\Carbon::parse($auction->end_date)->toDayDateTimeString() }}</dd>
            </div>
        </dl>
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
                        <span class="font-semibold">{{ number_format((float) $bid->amount, 2) }}€</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
</section>
@endsection
