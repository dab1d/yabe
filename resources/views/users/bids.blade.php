@extends('layouts.app')

@section('title', 'My bidding history')

@section('content')
<section class="mx-auto max-w-4xl px-4 py-10">
    <h1 class="text-3xl">My bidding history</h1>

    <div class="mt-10 grid gap-6">
        @forelse ($bids as $bid)
            <article class="border-b border-neutral-200 pb-4">
                <h2 class="text-xl">
                    <a class="underline" href="{{ route('auctions.show', $bid->auction) }}">
                        {{ $bid->auction->title }}
                    </a>
                </h2>
                <dl class="mt-2 grid gap-2">
                    <div>
                        <dt class="inline font-semibold">Your bid:</dt>
                        <dd class="inline">{{ number_format((float) $bid->amount, 2) }}€</dd>
                    </div>
                    <div>
                        <dt class="inline font-semibold">Auction status:</dt>
                        <dd class="inline">{{ ucfirst($bid->auction->status) }}</dd>
                        {{-- US53: the auction this bid won, so the winner can go on to the transaction --}}
                        @if ($bid->auction->id_winning_bid === $bid->id)
                            <dd class="inline font-semibold">Won</dd>
                        @endif
                    </div>
                    <div>
                        <dt class="inline font-semibold">Placed:</dt>
                        <dd class="inline">
                            <time datetime="{{ $bid->bid_date->toIso8601String() }}">
                                {{ $bid->bid_date->toDayDateTimeString() }}
                            </time>
                        </dd>
                    </div>
                </dl>
            </article>
        @empty
            <p>You have not placed any bids yet.</p>
        @endforelse
    </div>
</section>
@endsection
