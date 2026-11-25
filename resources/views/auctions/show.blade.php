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
